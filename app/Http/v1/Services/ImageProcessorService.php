<?php

namespace App\Http\v1\Services;

use App\Http\v1\Dto\Images\CreateImageRequestDTO;
use App\Http\v1\Dto\Images\ImageDto;
use App\Http\v1\Dto\Images\ImageRequestDTO;
use App\Http\v1\Dto\Images\ImageResponseDTO;
use App\Http\v1\Dto\Images\UpdateImageRequestDTO;
use App\Http\v1\Enums\ImageSize;
use App\Http\v1\Enums\ImageType;
use App\Http\v1\Helpers\ImagePathGenerator;
use App\Http\v1\Jobs\Images\ImageResizeJob;
use App\Models\Images;
use App\Models\ImagesProcessChain;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Intervention\Image\Interfaces\ImageInterface;
use SplFileInfo;

class ImageProcessorService
{
    private ImageStorageService $imageStorage;

    private ImageManipulatorService $imageManipulator;

    private ImagePathGenerator $imagePathGenerator;

    /**
     * @param ImageStorageService $imageStorage
     * @param ImageManipulatorService $imageManipulator
     * @param ImagePathGenerator $imagePathGenerator
     */
    public function __construct(
        ImageStorageService $imageStorage,
        ImageManipulatorService $imageManipulator,
        ImagePathGenerator $imagePathGenerator
    ) {
        $this->imageStorage = $imageStorage;
        $this->imageManipulator = $imageManipulator;
        $this->imagePathGenerator = $imagePathGenerator;
    }

    /**
     * Запуск заданий на создание изображений
     *
     * @param CreateImageRequestDTO $requestDTO
     * @return ImageResponseDTO
     */
    public function createImages(CreateImageRequestDTO $requestDTO): ImageResponseDTO
    {
        $chain = ImagesProcessChain::createProcessingChain();

        $imageResponseDto = $this->processAndStoreImage($requestDTO, $chain->id);

        ImageResizeJob::dispatch($imageResponseDto->images, Str::uuid(), $requestDTO->productId, $chain->id);

        return $imageResponseDto;
    }

    /**
     * Обновление конкретного изображения
     *
     * @param UpdateImageRequestDTO $requestDTO
     * @return ImageResponseDTO
     */
    public function updateImage(UpdateImageRequestDTO $requestDTO): ImageResponseDTO
    {
        $chain = ImagesProcessChain::createProcessingChain();

        $images = $requestDTO->uuid ?
            Images::query()->findOrFail($requestDTO->uuid) :
            Images::getProductImagesByTypeId($requestDTO->productId, $requestDTO->typeId);
        if (empty($images)) {
            abort(404, 'Изображения не найдены');
        }

        $this->deleteImages($images);

        $imageResponseDto = $this->processAndStoreImage($requestDTO, $chain->id);

        ImageResizeJob::dispatch($imageResponseDto->images, Str::uuid(), $requestDTO->productId, $chain->id);

        return $imageResponseDto;
    }

    /**
     * Удаление изображений и связей
     *
     * @param array<int, Images> $images
     * @return void
     */
    public function deleteImages(array $images): void
    {
        foreach ($images as $image) {
            $partialPath = $this->imagePathGenerator->getPartialPath($image->productId, $image->typeId);
            $this->imageStorage->deleteAndPrune($partialPath, $image->name.'.'.$image->extension);
            Images::deleteImage($image);
        }
    }

    /**
     * Сохранение изображений в базу и файловую систему
     *
     * @param array<string, mixed> $imageData
     * @param string $image
     * @return Images
     */
    public function saveImage(array $imageData, string $image): Images
    {
        if (empty($imageData['path'])) {
            $savePath = $this->generateImagePath(
                $imageData['productId'],
                $imageData['typeId'],
                $imageData['name'],
                $imageData['dimension'],
                $imageData['extension'],
            );
            $name = pathinfo($savePath, PATHINFO_FILENAME);
            $imageData['path'] = $savePath;
            $imageData['name'] = $name;
        }
        $size = $this->imageStorage->store($image, $imageData['path']);

        $imageData['size'] = $size;
        $imageData['dimension'] = implode('x', $imageData['dimension']);

        return Images::saveImage($imageData);
    }

    /**
     *
     *
     * @param string $productId
     * @param int $typeId
     * @param string $name
     * @param array $dimension
     * @param string $ext
     * @return string
     */
    public function generateImagePath(string $productId, int $typeId, string $name, array $dimension, string $ext): string
    {
        return $this->imagePathGenerator->generatePath(
            $productId,
            $typeId,
            $name,
            $dimension,
            $ext
        );
    }

    /**
     * Обрабатывает, сохраняет и формирует DTO для ответа
     *
     * @param ImageRequestDTO $requestDTO
     * @param string $chainId
     * @return ImageResponseDTO
     */
    private function processAndStoreImage(ImageRequestDTO $requestDTO, string $chainId): ImageResponseDTO
    {
        $responseDto = new ImageResponseDTO(
            uuid: $chainId,
            productId: $requestDTO->productId,
            typeId: $requestDTO->typeId,
            images: []
        );

        foreach ($requestDTO->images as $uploadedFile) {
            $imageInstance = $this->imageManipulator->read($uploadedFile);
            $imageString = $this->imageManipulator->getImageString($imageInstance);

            $dimension = [$imageInstance->width(), $imageInstance->height()];

            $ext = $this->imageManipulator->getImageExtension($imageInstance);

            $imagePath = $this->imagePathGenerator->generatePath(
                $requestDTO->productId,
                $requestDTO->typeId,
                $requestDTO->name,
                $dimension,
                $ext,
            );
            $imageData = [
                'productId' => $requestDTO->productId,
                'name' => pathinfo($imagePath, PATHINFO_FILENAME),
                'path' => $imagePath,
                'dimension' => $dimension,
                'extension' => $ext,
            ];

            // Если тип главный, сохраняем сначала оригинал
            if (ImageType::TYPE_MAIN->code() === $requestDTO->typeId) {
                $originalData = $imageData;
                $originalData['typeId'] = ImageType::TYPE_ORIGINAL->code();
                $this->saveImage($originalData, $imageString);
            }

            // Сохраняем главный файл (или не главный, если тип другой)
            $imageData['typeId'] = $requestDTO->typeId;
            $imageModel = $this->saveImage($imageData, $imageString);

            $responseDto->images[] = $this->buildImageDto($imageModel);
        }

        return $responseDto;
    }

    /**
     * Сборка DTO из модели
     *
     * @param Images $image
     * @return ImageDto
     */
    private function buildImageDto(Images $image): ImageDto
    {
        return new ImageDto(
            name: $image->name,
            path: $image->path,
            typeId: $image->typeId,
            productId: $image->productId,
            ext: $image->extension,
            size: $image->size,
            dimension: $image->getArrayDimension(),
        );
    }
}
