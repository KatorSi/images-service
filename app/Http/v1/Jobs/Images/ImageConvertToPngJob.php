<?php

namespace App\Http\v1\Jobs\Images;

use App\Http\v1\Dto\Images\ImageDto;
use App\Http\v1\Helpers\ImagePathGenerator;
use App\Http\v1\Services\ImageManipulatorService;
use App\Http\v1\Services\ImageStorageService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ImageConvertToPngJob extends BaseImageJob
{
    /** @var string Название очереди */
    public string $queueName = 'image_convert_to_png';

    /** @var string Формат конвертации */
    protected string $format = 'png';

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

        $processedDto = [];
        Log::info('Выполнение задания: '.$this->uuid);
        $this->updateChainStep('convertToPng', $this->toArray());
        Log::info('Процесс генерации изображений в формат '.$this->format);
        foreach ($this->imagesDto as $imageDto) {
            $imagesToConvert = $imageDto->resized ?: [$imageDto];
            $convertedDto = [];
            foreach ($imagesToConvert as $image) {
                $imageInterface = $this->getImageInterface($image->path);
                $imageConvertedInterface = $this->convertToPng($imageInterface);

                $imageConvertedPath = $this->changeExtensionPath($image->path, $this->format);

                $isSave = $this->storeImage($imageConvertedPath, $imageConvertedInterface);

                if ($isSave) {
                    $convertedDto = new ImageDto(
                        name: $imageDto->name,
                        path: $imageConvertedPath,
                        typeId: $imageDto->typeId,
                        productId: $imageDto->productId,
                        ext: 'png',
                        size: $this->size($imageConvertedPath),
                        dimension: $image->dimension,
                    );
                }
            }
            $imageDto->converted['png'] = $convertedDto;
            $processedDto[] = $imageDto;
        }
        if ($this->chainUuid) {
            ImageOptimizationJob::dispatch($processedDto, Str::uuid(), $this->productId, $this->chainUuid);
        }
    }

    /**
     * Данные задания в массиве
     *
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'product_id' => $this->productId,
            'chain_id' => $this->chainUuid,
            'queue' => $this->queue,
        ];
    }
}
