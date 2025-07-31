<?php

namespace App\Http\v1\Jobs\Images;

use App\Http\v1\Dto\Images\ImageDto;
use App\Http\v1\Enums\ImageMimes;
use App\Http\v1\Enums\ImageSize;
use App\Http\v1\Services\ImageManipulatorService;
use App\Http\v1\Services\ImageStorageService;
use App\Traits\TrackChainTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ImageResizeJob extends BaseImageJob
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use TrackChainTrait;

    /** @var string Название очереди */
    public string $queueName = 'image_resize';

    /**
     * Конструктор задания
     *
     * @param array<int, ImageDto> $imagesDto
     * @param string $uuid
     * @param string $productId
     * @param string|null $chainUuid
     */
    public function __construct(array $imagesDto, string $uuid, string $productId, ?string $chainUuid = null)
    {
        parent::__construct($imagesDto, $uuid, $productId, $chainUuid);

        $this->queue = $this->queueName;
    }

    /**
     * Выполнение задания
     *
     * @param ImageManipulatorService $imageManipulator
     * @param ImageStorageService $imageStorage
     * @return void
     *
     * @throws Throwable
     */
    public function handle(
        ImageManipulatorService $imageManipulator,
        ImageStorageService $imageStorage
    ): void {
        parent::handle($imageManipulator, $imageStorage);

        Log::info('Выполнение задания: '.$this->uuid);
        $this->updateChainStep('resize', $this->toArray());
        Log::info('Процесс генерации разных разрешений');
        foreach ($this->imagesDto as $imageDto) {
            $imageInterface = $this->getImageInterface($imageDto->path);
            foreach (ImageSize::getAllDimensions() as $dimension) {
                $resizedImageInterface = $this->resize($imageInterface, $dimension[0], $dimension[1]);

                $resizedImagePath = $this->changeDimensionPath(
                    $imageDto->path,
                    $imageDto->dimension,
                    $dimension,
                );

                $isSave = $this->storeImage($resizedImagePath, $resizedImageInterface);
                if ($isSave) {
                    $imageDto->resized[implode('x', $dimension)] = new ImageDto(
                        name: $imageDto->name,
                        path: $resizedImagePath,
                        typeId: $imageDto->typeId,
                        productId: $imageDto->productId,
                        extension: $imageDto->extension,
                        size: $this->size($resizedImagePath),
                        dimension: $dimension,
                    );
                }
            }

            if ($this->chainUuid) {
                $this->dispatchConvertBatch($imageDto);
            }
        }
    }

    /**
     * Выполнение пакета заданий на конверт изображений
     *
     * @param ImageDto $imageDto
     * @return void
     * @throws Throwable
     */
    public function dispatchConvertBatch(ImageDto $imageDto): void
    {
        $formats = ImageMimes::getAllMimes();
        $needToConvert = array_values(array_diff($formats, [$imageDto->extension]));

        $convertJobs = [];
        foreach ($needToConvert as $format) {
            $convertJobs[] = new ImageConvertToJob(
                [$imageDto],
                Str::uuid(),
                $this->productId,
                $format,
                $this->chainUuid
            );
        }

        if (!empty($convertJobs)) {
            $productId = $this->productId;
            $chainUuid = $this->chainUuid;
            Bus::batch($convertJobs)
                ->then(static function ($batch) use ($needToConvert, $imageDto, $productId, $chainUuid) {
                    foreach ($needToConvert as $format) {
                        $cacheKey = 'chain:'.$chainUuid.':image:'.$imageDto->name.':convert:'.$format;
                        $imageDto->converted[$format] = Cache::get($cacheKey);
                        Cache::forget($cacheKey);
                    }

                    ImageOptimizationJob::dispatch([$imageDto], Str::uuid(), $productId, $chainUuid);
                })
                ->onQueue($convertJobs[0]->queueName)
                ->name('Конвертация изображений товара:'.$this->productId)
                ->dispatch();
        }
    }
}
