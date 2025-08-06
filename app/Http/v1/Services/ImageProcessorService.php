<?php

namespace App\Http\v1\Services;

use App\Http\v1\Dto\Images\DeleteImageRequestDTO;
use App\Http\v1\Dto\Images\GetImageRequestDTO;
use App\Http\v1\Dto\Images\GetImageResponseDTO;
use App\Http\v1\Dto\Images\ImageDto;
use App\Http\v1\Dto\Images\ImageRequestDTO;
use App\Http\v1\Dto\Images\ImageResponseDTO;
use App\Http\v1\Dto\Images\UpdateImageRequestDTO;
use App\Http\v1\Enums\ImageType;
use App\Http\v1\Jobs\Images\ImageResizeJob;
use App\Models\Images;
use App\Models\ImagesProcessChain;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Throwable;

class ImageProcessorService
{
    /** @var ImageStorageService */
    private ImageStorageService $imageStorage;

    /** @var ImageManipulatorService */
    private ImageManipulatorService $imageManipulator;

    /**
     * @param ImageStorageService $imageStorage
     * @param ImageManipulatorService $imageManipulator
     */
    public function __construct(
        ImageStorageService $imageStorage,
        ImageManipulatorService $imageManipulator
    ) {
        $this->imageStorage = $imageStorage;
        $this->imageManipulator = $imageManipulator;
    }

    /**
     * Метод создания изображений
     *
     * @param ImageRequestDTO $requestDto
     * @return ImageResponseDTO
     * @throws Throwable
     */
    public function createImages(ImageRequestDTO $requestDto): ImageResponseDTO
    {
        $chain = ImagesProcessChain::createProcessingChain();

        $imageResponseDto = $this->processAndStoreImage($requestDto, $chain->id);

        ImageResizeJob::dispatch($imageResponseDto->images, Str::uuid(), $requestDto->productId, $chain->id);

        return $imageResponseDto;
    }

    /**
     * Метод получения изображения
     *
     * @param GetImageRequestDTO $requestDto
     * @return GetImageResponseDTO
     */
    public function getImage(GetImageRequestDTO $requestDto): GetImageResponseDTO
    {
        $image = Images::getById($requestDto->uuid);
        $urls = $this->imageStorage->getAllImageUrls($image->productId, $image->typeId, $image->name);

        return new GetImageResponseDTO($image, $urls->toArray());
    }

    /**
     * Метод обновления изображения/й
     *
     * @param UpdateImageRequestDTO $requestDTO
     * @return ImageResponseDTO
     * @throws Throwable
     */
    public function updateImage(UpdateImageRequestDTO $requestDTO): ImageResponseDTO
    {
        $images = $this->getImagesByRequestDto($requestDTO);
        if ($images->isEmpty()) {
            abort(404, 'Images не найдены');
        }

        $chain = ImagesProcessChain::createProcessingChain();
        $this->removeOldImages($images, $requestDTO->imageId);
        $newImageResponse = $this->processAndStoreImage($requestDTO, $chain->id);
        
        ImageResizeJob::dispatch($newImageResponse->images, Str::uuid(), $requestDTO->productId, $chain->id);
        return $newImageResponse;
    }

    private function removeOldImages(Collection $images, ?string $imageId): void
    {
        if ($imageId) {
            $this->removeOldImageFiles($images);
        } else {
            foreach ($images as $image) {
                $this->removeImage($image);
            }
        }
    }

    private function removeOldImageFiles(Collection $images): void
    {
        foreach ($images as $image) {
            $imagePaths = $this->imageStorage->getAllImagePaths($image->productId, $image->typeId, $image->name);
            foreach ($imagePaths as $imagePath) {
                $this->imageStorage->deleteAndPrune($imagePath);
            }
        }
    }

    /**
     * Метод удаление изображений и связей
     *
     * @param DeleteImageRequestDTO $requestDTO
     * @return ImageResponseDTO
     * @throws Throwable
     */
    public function deleteImages(DeleteImageRequestDTO $requestDTO): ImageResponseDTO
    {
        $images = $this->getImagesByRequestDto($requestDTO);
        $responseDTO = new ImageResponseDTO(
            chainUuid: null,
            productId: $requestDTO->productId,
            typeId: $requestDTO->typeId,
            images: []
        );
        foreach ($images as $image) {
            $responseDTO->images[] = $this->buildImageDto($image)->toArray();
            $this->removeImage($image);
        }

        return $responseDTO;
    }

    /**
     * Удаление изображения из системы
     *
     * @param Images $image
     * @return void
     * @throws Throwable
     */
    public function removeImage(Images $image): void
    {
        $imagePaths = $this->imageStorage->getAllImagePaths($image->productId, $image->typeId, $image->name);

        foreach ($imagePaths as $imagePath) {
            $this->imageStorage->deleteAndPrune($imagePath);
        }

        Images::deleteImage($image);
    }

    /**
     * Сохранение изображений в базу и файловую систему
     *
     * @param array<string, mixed> $imageData
     * @param string $image
     * @return Images
     * @throws Throwable
     */
    public function saveImage(array $imageData, string $image): Images
    {
        if (empty($imageData['path'])) {
            $savePath = $this->imageStorage->generateImagePath(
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
     * Обрабатывает, сохраняет и формирует DTO для ответа
     *
     * @param ImageRequestDTO $requestDTO
     * @param string $chainId
     * @return ImageResponseDTO
     * @throws Throwable
     */
    private function processAndStoreImage(ImageRequestDTO $requestDTO, string $chainId): ImageResponseDTO
    {
        $responseDto = new ImageResponseDTO(
            chainUuid: $chainId,
            productId: $requestDTO->productId,
            typeId: $requestDTO->typeId,
            images: []
        );

        foreach ($requestDTO->images as $uploadedFile) {
            $imageInstance = $this->imageManipulator->read($uploadedFile);
            $imageString = $this->imageManipulator->getImageString($imageInstance);

            $dimension = [$imageInstance->width(), $imageInstance->height()];

            $ext = $this->imageManipulator->getImageExtension($imageInstance);

            $imagePath = $this->imageStorage->generateImagePath(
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
            if ($requestDTO->typeId === ImageType::TYPE_MAIN->value) {
                $originalData = $imageData;
                $originalData['typeId'] = ImageType::TYPE_ORIGINAL->value;
                $this->saveImage($originalData, $imageString);
            }

            // сохраняем uuid обновляемого изображения
            if ($requestDTO->imageId) {
                $existingImage = Images::find($requestDTO->imageId);
                $imageData['uuid'] = $requestDTO->imageId;
                $imageData['name'] = $existingImage ? $existingImage->name : $imageData['name'];
            }

            // Сохраняем файл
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
            extension: $image->extension,
            size: $image->size,
            dimension: $image->getArrayDimension(),
        );
    }

    /**
     * Возвращает список изображений по запросу
     *
     * @param ImageRequestDTO $requestDTO
     * @return Collection
     */
    private function getImagesByRequestDto(ImageRequestDTO $requestDTO): Collection
    {
        $images = collect();

        if ($requestDTO->imageId) {
            return $images->push(Images::getById($requestDTO->imageId));
        }

        if ($requestDTO->typeId === ImageType::TYPE_MAIN->value) {
            $images = Images::getProductImagesByTypeId($requestDTO->productId, ImageType::TYPE_ORIGINAL->value);
        }

        return $images->merge(Images::getProductImagesByTypeId($requestDTO->productId, $requestDTO->typeId));
    }
}
