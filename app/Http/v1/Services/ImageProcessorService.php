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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Intervention\Image\Interfaces\ImageInterface;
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
     *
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
     *
     * @throws Throwable
     */
    public function updateImage(UpdateImageRequestDTO $requestDTO): ImageResponseDTO
    {
        $images = $this->getImagesByRequestDto($requestDTO);
        if ($images->isEmpty()) {
            abort(404, 'Images не найдены');
        }

        $chain = ImagesProcessChain::createProcessingChain();
        $newImageResponse = null;

        DB::transaction(function () use ($chain, $images, $requestDTO, &$newImageResponse) {
            $newImageResponse = $this->processAndStoreImage($requestDTO, $chain->id, $images->first()->name);
            $this->bulkImagesRemoval($images);
        });

        ImageResizeJob::dispatch($newImageResponse->images, Str::uuid(), $requestDTO->productId, $chain->id);

        return $newImageResponse;
    }

    /**
     * Метод удаление изображений и связей
     *
     * @param DeleteImageRequestDTO $requestDTO
     * @return ImageResponseDTO
     *
     * @throws Throwable
     */
    public function deleteImages(DeleteImageRequestDTO $requestDTO): ImageResponseDTO
    {
        $images = $this->getImagesByRequestDto($requestDTO);
        if ($images->isEmpty()) {
            return new ImageResponseDTO(null, $requestDTO->productId, $requestDTO->typeId, []);
        }

        $responseDTO = new ImageResponseDTO(
            chainUuid: null,
            productId: $requestDTO->productId,
            typeId: $requestDTO->typeId,
            images: $images->map(static fn (Images $image) => $this->buildImageDto($image)->toArray())->all(),
        );

        $this->bulkImagesRemoval($images);

        return $responseDTO;
    }

    /**
     * Централизованное удаление изображений и моделей
     *
     * @param Collection<int, Images> $images
     * @return void
     */
    private function bulkImagesRemoval(Collection $images): void
    {
        if ($images->isEmpty()) {
            return;
        }
        $this->imageStorage->deleteImageFiles($images);

        Images::query()->whereIn('id', $images->pluck('id'))->delete();
    }

    /**
     * Обрабатывает, сохраняет и формирует DTO для ответа
     *
     * @param ImageRequestDTO $requestDTO
     * @param string $chainId
     * @param string|null $nameForUpdate
     * @return ImageResponseDTO
     *
     * @throws Throwable
     */
    private function processAndStoreImage(ImageRequestDTO $requestDTO, string $chainId, ?string $nameForUpdate = null): ImageResponseDTO
    {
        $savedImageDTOs = [];
        $imagesToSave = [];

        foreach ($requestDTO->images as $uploadedFile) {
            $imageInstance = $this->imageManipulator->read($uploadedFile);
            $imageString = $this->imageManipulator->getImageString($imageInstance);

            $mainImageData = $this->prepareImageData($requestDTO, $imageInstance, $nameForUpdate);
            $imagesToSave[] = ['data' => $mainImageData, 'content' => $imageString];

            if ($requestDTO->typeId === ImageType::TYPE_MAIN->value) {
                $mainImageData['typeId'] = ImageType::TYPE_ORIGINAL->value;
                $imagesToSave[] = ['data' => $mainImageData, 'content' => $imageString];
            }
        }

        $savedModels = $this->saveImages($imagesToSave);

        foreach ($savedModels as $imageModel) {
            if ($imageModel->typeId === $requestDTO->typeId) {
                $savedImageDTOs[] = $this->buildImageDto($imageModel);
            }
        }

        return new ImageResponseDTO($chainId, $requestDTO->productId, $requestDTO->typeId, $savedImageDTOs);
    }

    /**
     * Подготовка массива данных для сохранения модели Images
     *
     * @param ImageRequestDTO $requestDTO
     * @param ImageInterface $imageInstance
     * @param string|null $nameForUpdate
     * @return array
     */
    private function prepareImageData(
        ImageRequestDTO $requestDTO,
        ImageInterface $imageInstance,
        ?string $nameForUpdate
    ): array {
        $dimension = [$imageInstance->width(), $imageInstance->height()];
        $extension = $this->imageManipulator->getImageExtension($imageInstance);

        $path = $this->imageStorage->generateImagePath(
            $requestDTO->productId,
            $requestDTO->typeId,
            $requestDTO->name,
            $dimension,
            $extension
        );

        return [
            'uuid' => $requestDTO->imageId ?? Str::uuid()->toString(),
            'productId' => $requestDTO->productId,
            'typeId' => $requestDTO->typeId,
            'name' => $requestDTO->imageId ? $nameForUpdate : basename($path),
            'path' => $requestDTO->imageId ? str_replace(basename($path), $nameForUpdate, $path) : $path,
            'dimension' => implode('x', $dimension),
            'extension' => $extension,
        ];
    }

    /**
     * Массовое сохранение моделей
     *
     * @param array $imagesToSave
     * @return Collection<int, Images>
     */
    private function saveImages(array $imagesToSave): Collection
    {
        $imageDataForInsert = [];
        foreach ($imagesToSave as $image) {
            $image['data']['size'] = $this->imageStorage->store($image['content'], $image['data']['path']);
            $imageDataForInsert[] = $image['data'];
        }

        Images::insert($imageDataForInsert);

        $paths = array_column($imageDataForInsert, 'path');

        return Images::query()->whereIn('path', $paths)->get();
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
     * @return Collection<int, Images>
     */
    private function getImagesByRequestDto(ImageRequestDTO $requestDTO): Collection
    {
        if ($requestDTO->imageId) {
            $image = Images::query()->find($requestDTO->imageId);

            return $image ? collect([$image]) : collect();
        }

        $query = Images::query()->where('productId', $requestDTO->productId);

        $typesToFind = ($requestDTO->typeId === ImageType::TYPE_MAIN->value)
            ? [ImageType::TYPE_MAIN->value, ImageType::TYPE_ORIGINAL->value]
            : [$requestDTO->typeId];

        $query->whereIn('typeId', $typesToFind);

        return $query->get();
    }
}
