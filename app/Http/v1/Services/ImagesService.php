<?php

namespace App\Http\v1\Services;

use App\Http\v1\Dto\Images\CreateImageRequestDTO;
use App\Http\v1\Dto\Images\DeleteImageRequestDTO;
use App\Http\v1\Dto\Images\GetImageRequestDTO;
use App\Http\v1\Dto\Images\GetImageResponseDTO;
use App\Http\v1\Dto\Images\ImageRequestDTO;
use App\Http\v1\Dto\Images\ImageResponseDTO;
use App\Http\v1\Dto\Images\UpdateImageRequestDTO;
use App\Http\v1\Requests\Images\CreateImagesRequest;
use App\Http\v1\Requests\Images\UpdateImageByIdRequest;
use App\Http\v1\Requests\Images\UpdateImageByTypeRequest;
use App\Models\Images;
use App\Models\Products;
use App\Traits\CheckUuidTrait;
use Illuminate\Pagination\LengthAwarePaginator;

class ImagesService
{
    use CheckUuidTrait;

    private ImageProcessorService $imageProcessorService;

    public function __construct(ImageProcessorService $imageProcessorService)
    {
        $this->imageProcessorService = $imageProcessorService;
    }

    /**
     * Создает/загружает изображение
     *
     * @param CreateImagesRequest $request
     * @return ImageResponseDTO
     */
    public function create(CreateImagesRequest $request): ImageResponseDTO
    {
        $dtoData = $request->validated();
        $product = Products::query()->findOrFail($dtoData['productId']);
        $dtoData['name'] = $product->name;

        $imageRequestDto = new CreateImageRequestDTO(
            name: $product->name,
            productId: $product->uuid,
            typeId: $dtoData['typeId'],
            images: $dtoData['images'],
        );

        // $this->buildImageRequestDto($dtoData, $request->method());

        return $this->imageProcessorService->createImages($imageRequestDto);
    }

    /**
     * Обновление изображения
     *
     * @param string $uuid
     * @param UpdateImageByIdRequest $request
     * @return ImageResponseDTO
     */
    public function update(string $uuid, UpdateImageByIdRequest $request): ImageResponseDTO
    {
        $this->checkUuid($uuid);

        $image = Images::query()->findOrFail($uuid)->loadMissing('product');
        $dtoData = $request->validated();

        $imageRequestDto = new UpdateImageRequestDTO(
            name: $image->product->name,
            productId: $image->productId,
            typeId: $image->typeId,
            images: $dtoData['images'],
            imageId: $uuid,
        );
        // $this->buildImageRequestDto($dtoData, $request->method());

        return $this->imageProcessorService->updateImage($imageRequestDto);
    }

    /**
     * Обновление изображений конкретного типа
     *
     * @param int $typeId
     * @param UpdateImageByTypeRequest $request
     * @return ImageResponseDTO
     */
    public function updateAll(int $typeId, UpdateImageByTypeRequest $request): ImageResponseDTO
    {
        $dtoData = $request->validated();

        $product = Products::query()->findOrFail($dtoData['productId']);

        $imageRequestDto = new UpdateImageRequestDTO(
            name: $product->name,
            productId: $product->uuid,
            typeId: $typeId,
            images: $dtoData['images'],
        );
        // $this->buildImageRequestDto($dtoData, $request->method());

        return $this->imageProcessorService->updateImage($imageRequestDto);
    }

    /**
     * Удаление изображения
     *
     * @param string $uuid
     * @return ImageResponseDTO
     */
    public function delete(string $uuid): ImageResponseDTO
    {
        $this->checkUuid($uuid);

        $image = Images::query()->findOrFail($uuid)->loadMissing('product');

        $imageRequestDto = new DeleteImageRequestDTO(
            name: $image->product->name,
            productId: $image->product->uuid,
            typeId: $image->typeId,
            images: [],
            imageId: $image->uuid,
        );
        // $this->buildImageRequestDto($dtoData, 'DELETE');

        return $this->imageProcessorService->deleteImages($imageRequestDto);
    }

    /**
     * Удаления всех изображений товара конкретного типа
     *
     * @param string $productUuid
     * @param int $typeId
     * @return ImageResponseDTO
     */
    public function deleteAll(string $productUuid, int $typeId): ImageResponseDTO
    {
        $this->checkUuid($productUuid);

        $product = Products::query()->findOrFail($productUuid);

        $imageRequestDto = new DeleteImageRequestDTO(
            name: $product->name,
            productId: $product->uuid,
            typeId: $typeId,
            images: [],
        );
        // $this->buildImageRequestDto($dtoData, 'DELETE');

        return $this->imageProcessorService->deleteImages($imageRequestDto);
    }

    /**
     * Получает изображения товара
     *
     * @param string $uuid
     * @return GetImageResponseDTO
     */
    public function get(string $uuid): GetImageResponseDTO
    {
        $this->checkUuid($uuid);

        $imageRequestDto = new GetImageRequestDTO(
            uuid: $uuid,
            productId: null,
            typeId: null,
        );

        // $this->buildImageRequestDto($dtoData, 'GET');

        return $this->imageProcessorService->getImage($imageRequestDto);
    }

    /**
     * Получает все изображения товара конкретного типа
     *
     * @param string $productUuid
     * @param int $typeId
     * @return LengthAwarePaginator
     */
    public function getAll(string $productUuid, int $typeId): LengthAwarePaginator
    {
        $this->checkUuid($productUuid);

        $product = Products::query()->findOrFail($productUuid);

        return $product->images()->where('typeId', $typeId)->paginate(
            500,
            ['*'],
            'page',
            1
        );
    }

    /**
     * Возвращает dto изображения
     *
     * @param array<string, mixed> $data
     * @param string $method
     * @return ImageRequestDTO
     */
    /*public function buildImageRequestDto(array $data, string $method): ImageRequestDTO
    {
        return match ($method) {
            'POST' => new CreateImageRequestDTO(
                name: $data['name'],
                productId: $data['productId'],
                typeId: $data['typeId'],
                images: $data['images'],
            ),
            'PATCH', 'PUT' => new UpdateImageRequestDTO(
                name: $data['name'],
                productId: $data['productId'],
                typeId: $data['typeId'],
                images: $data['images'],
                imageId: $data['imageId'] ?? null,
            ),
            'DELETE' => new DeleteImageRequestDTO(
                name: $data['name'],
                productId: $data['productId'],
                typeId: $data['typeId'],
                images: [],
                imageId: $data['imageId'] ?? null
            ),
        };
    }*/
}
