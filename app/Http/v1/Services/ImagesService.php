<?php

namespace App\Http\v1\Services;

use App\Http\v1\Dto\Images\CreateImageRequestDTO;
use App\Http\v1\Dto\Images\DeleteImageRequestDTO;
use App\Http\v1\Dto\Images\ImageRequestDTO;
use App\Http\v1\Dto\Images\ImageResponseDTO;
use App\Http\v1\Dto\Images\UpdateImageRequestDTO;
use App\Http\v1\Exceptions\BadRequestException;
use App\Http\v1\Requests\Images\CreateImagesRequest;
use App\Http\v1\Requests\Images\UpdateImageByIdRequest;
use App\Http\v1\Requests\Images\UpdateImageByTypeRequest;
use App\Models\Images;
use App\Models\Products;
use App\Traits\CheckUuidTrait;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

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

        $imageRequestDto = $this->buildImageRequestDto($dtoData, $request->method());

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

        $image = Images::query()->findOrFail($uuid);

        $dtoData = $request->validated();
        $dtoData['typeId'] = $image->typeId;
        $dtoData['name'] = $image->product()->first()->name;
        $dtoData['productId'] = $image->productId;
        $dtoData['imageId'] = $image->uuid;

        /** @var UpdateImageRequestDTO $imageRequestDto */
        $imageRequestDto = $this->buildImageRequestDto($dtoData, $request->method());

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

        $dtoData['typeId'] = $typeId;
        $dtoData['name'] = $product->name;
        $dtoData['productId'] = $product->uuid;

        /** @var UpdateImageRequestDTO $imageRequestDto */
        $imageRequestDto = $this->buildImageRequestDto($dtoData, $request->method());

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

        $image = Images::query()->findOrFail($uuid);

        $product = $image->product()->first();
        $dtoData['typeId'] = $image->typeId;
        $dtoData['name'] = $product->name;
        $dtoData['productId'] = $product->uuid;
        $dtoData['imageId'] = $image->uuid;

        /** @var DeleteImageRequestDTO $imageRequestDto */
        $imageRequestDto = $this->buildImageRequestDto($dtoData, 'DELETE');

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

        $dtoData['typeId'] = $typeId;
        $dtoData['name'] = $product->name;
        $dtoData['productId'] = $product->uuid;

        /** @var DeleteImageRequestDTO $imageRequestDto */
        $imageRequestDto = $this->buildImageRequestDto($dtoData, 'DELETE');

        return $this->imageProcessorService->deleteImages($imageRequestDto);
    }

    /**
     * Получает изображения товара
     *
     * @param string $uuid
     * @return Images
     */
    public function get(string $uuid): Images
    {
        $this->checkUuid($uuid);

        return Images::query()->findOrFail($uuid);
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
    public function buildImageRequestDto(array $data, string $method): ImageRequestDTO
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
    }
}
