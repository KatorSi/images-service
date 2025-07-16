<?php

namespace App\Http\v1\Jobs\Images;

use App\Http\v1\Dto\Images\ImageDto;
use App\Http\v1\Helpers\ImagePathGenerator;
use App\Http\v1\Services\ImageManipulatorService;
use App\Http\v1\Services\ImageStorageService;
use Illuminate\Bus\Batchable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class ImageConvertToJob extends BaseImageJob
{
    use Batchable;

    /** @var string Название очереди */
    public string $queueName = 'image_convert';

    /** @var string Формат конвертации */
    protected string $format;

    /**
     * Конструктор задания
     *
     * @param array<int, ImageDto> $imagesDto
     * @param string $uuid
     * @param string $productId
     * @param string $format
     * @param string|null $chainUuid
     */
    public function __construct(
        array $imagesDto,
        string $uuid,
        string $productId, string $format, ?string $chainUuid = null)
    {
        parent::__construct($imagesDto, $uuid, $productId, $chainUuid);

        $this->format = $format;
    }

    /**
     * Выполнение задания
     *
     * @param ImageManipulatorService $imageManipulator
     * @param ImagePathGenerator $imagePathGenerator
     * @param ImageStorageService $imageStorage
     * @return void
     *
     * @throws Throwable
     */
    public function handle(
        ImageManipulatorService $imageManipulator,
        ImageStorageService $imageStorage,
        ImagePathGenerator $imagePathGenerator
    ): void {
        parent::handle($imageManipulator, $imageStorage, $imagePathGenerator);

        // $processedDto = [];
        Log::info('Выполнение задания: '.$this->uuid);
        $this->updateChainStep('convert_to_'.$this->format, $this->toArray());
        foreach ($this->imagesDto as $imageDto) {
            Log::info('Процесс конвертации изображения '.$imageDto->name.' в формат '.$this->format);
            $imagesToConvert = $imageDto->resized ?: [$imageDto];
            $convertedDto = [];
            foreach ($imagesToConvert as $image) {
                $imageInterface = $this->getImageInterface($image->path);
                $imageConvertedInterface = $this->convertTo($imageInterface, $this->format);

                $imageConvertedPath = $this->changeExtensionPath($image->path, $this->format);

                $isSave = $this->storeImage($imageConvertedPath, $imageConvertedInterface);
                if ($isSave) {
                    $convertedDto[] = new ImageDto(
                        name: $imageDto->name,
                        path: $imageConvertedPath,
                        typeId: $imageDto->typeId,
                        productId: $imageDto->productId,
                        ext: $this->format,
                        size: $this->size($imageConvertedPath),
                        dimension: $image->dimension,
                    );
                }
            }

            $imageDto->converted[$this->format] = $convertedDto;
            Cache::put(
                'chain:'.$this->chainUuid.':image:'.$imageDto->name.':convert:'.$this->format,
                $imageDto,
                now()->addHour()
            );
        }
    }
}
