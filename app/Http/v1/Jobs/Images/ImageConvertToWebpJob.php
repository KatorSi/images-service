<?php

namespace App\Http\v1\Jobs\Images;

use App\Http\v1\Dto\Images\ImageDto;
use App\Http\v1\Helpers\ImagePathGenerator;
use App\Http\v1\Services\ImageManipulatorService;
use App\Http\v1\Services\ImageStorageService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ImageConvertToWebpJob extends BaseImageJob
{

    /** @var string Название очереди */
    public string $queueName = 'image_convert_to_webp';

    /** @var string Формат конвертации */
    protected string $format = 'webp';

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
        $this->updateChainStep('convertToWebp', $this->toArray());
        Log::info('Процесс генерации изображений в формат '.$this->format);
        foreach ($this->imagesDto as $imageDto) {
            $imagesToConvert = $imageDto->resized ?: [$imageDto];
            $convertedDto = [];
            foreach ($imagesToConvert as $image) {
                $imageInterface = $this->getImageInterface($image->path);
                $imageConvertedInterface = $this->convertToWebp($imageInterface);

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
            $imageDto->converted['webp'] = $convertedDto;
            $processedDto[] = $imageDto;
        }
        if ($this->chainUuid) {
            ImageConvertToPngJob::dispatch($processedDto, Str::uuid(), $this->productId, $this->chainUuid);
        }
    }
}
