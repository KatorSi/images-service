<?php

namespace App\Http\v1\Services;

use App\Http\v1\Dto\Images\CreateImageRequestDTO;
use App\Http\v1\Dto\Images\DeleteImageRequestDTO;
use App\Http\v1\Dto\Images\GetImageRequestDTO;
use App\Http\v1\Dto\Images\GetImageResponseDTO;
use App\Http\v1\Dto\Images\ImageResponseDTO;
use App\Http\v1\Dto\Images\UpdateImageRequestDTO;
use App\Http\v1\Enums\ImageType;
use App\Http\v1\Exceptions\RestException;
use App\Http\v1\Requests\Images\CreateImagesRequest;
use App\Http\v1\Requests\Images\UpdateImageByIdRequest;
use App\Http\v1\Requests\Images\UpdateImageByTypeRequest;
use App\Http\v1\Resources\Chains\ChainsDtoResource;
use App\Models\Images;
use App\Models\ImagesProcessChain;
use App\Models\Products;
use App\Traits\CheckUuidTrait;
use FunctionalPHP\FantasyLand\Chain;
use Throwable;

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
     *
     * @throws Throwable
     */
    public function create(CreateImagesRequest $request): ImageResponseDTO
    {
        $dtoData = $request->validated();
        $product = Products::query()->findOrFail($dtoData['productId']); // мб лишнее или перенести в реквест
        $dtoData['name'] = $product->name;

        $imageRequestDto = new CreateImageRequestDTO(
            name: $product->name,
            productId: $product->uuid,
            typeId: $dtoData['typeId'],
            images: $dtoData['images'],
        );

        return $this->imageProcessorService->createImages($imageRequestDto);
    }

    /**
     * Обновление изображения
     *
     * @param string $uuid
     * @param UpdateImageByIdRequest $request
     * @return ImageResponseDTO
     *
     * @throws Throwable
     */
    public function update(string $uuid, UpdateImageByIdRequest $request): ImageResponseDTO
    {
        $this->checkUuid($uuid);

        $image = Images::query()->findOrFail($uuid);
        $this->checkValidType($image->typeId);
        $image->loadMissing('product');

        $dtoData = $request->validated();

        $imageRequestDto = new UpdateImageRequestDTO(
            name: $image->product->name,
            productId: $image->productId,
            typeId: $image->typeId,
            images: $dtoData['images'],
            imageId: $uuid,
        );

        return $this->imageProcessorService->updateImage($imageRequestDto);
    }

    /**
     * Обновление изображений конкретного типа
     *
     * @param string $productId
     * @param int $typeId
     * @param UpdateImageByTypeRequest $request
     * @return ImageResponseDTO
     *
     * @throws Throwable
     */
    public function updateAll(string $productId, int $typeId, UpdateImageByTypeRequest $request): ImageResponseDTO
    {
        $this->checkUuid($productId);

        $dtoData = $request->validated();

        $this->checkValidType($typeId);

        $product = Products::query()->findOrFail($productId);

        $imageRequestDto = new UpdateImageRequestDTO(
            name: $product->name,
            productId: $product->uuid,
            typeId: $typeId,
            images: $dtoData['images'],
        );

        return $this->imageProcessorService->updateImage($imageRequestDto);
    }

    /**
     * Удаление изображения
     *
     * @param string $uuid
     * @return ImageResponseDTO
     *
     * @throws Throwable
     */
    public function delete(string $uuid): ImageResponseDTO
    {
        $this->checkUuid($uuid);

        $image = Images::query()->findOrFail($uuid);
        $this->checkValidType($image->typeId);
        $image->loadMissing('product');

        $imageRequestDto = new DeleteImageRequestDTO(
            name: $image->product->name,
            productId: $image->product->uuid,
            typeId: $image->typeId,
            images: [],
            imageId: $image->uuid,
        );

        return $this->imageProcessorService->deleteImages($imageRequestDto);
    }

    /**
     * Удаления всех изображений товара конкретного типа
     *
     * @param string $productUuid
     * @param int $typeId
     * @return ImageResponseDTO
     *
     * @throws Throwable
     */
    public function deleteAll(string $productUuid, int $typeId): ImageResponseDTO
    {
        $this->checkUuid($productUuid);

        $product = Products::query()->findOrFail($productUuid);

        $this->checkValidType($typeId);

        $imageRequestDto = new DeleteImageRequestDTO(
            name: $product->name,
            productId: $product->uuid,
            typeId: $typeId,
            images: [],
        );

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

        return $this->imageProcessorService->getImage($imageRequestDto);
    }

    /**
     * Получает все изображения товара конкретного типа
     *
     * @param string $productUuid
     * @param int $typeId
     * @return array<int, GetImageResponseDTO>
     */
    public function getAll(string $productUuid, int $typeId): array
    {
        $this->checkUuid($productUuid);

        $product = Products::query()->findOrFail($productUuid);
        $images = $product->images()->where(['type_id' => $typeId])->get();
        $imagesDtos = [];
        /** @var Images $image */
        foreach ($images as $image) {
            $imageRequestDto = new GetImageRequestDTO(
                uuid: $image->uuid,
                productId: $product->uuid,
                typeId: $image->typeId,
            );
            $imagesDtos[] = $this->imageProcessorService->getImage($imageRequestDto);
        }

        return $imagesDtos;
    }

    /**
     * Получает данные о цепочке
     *
     * @param string $chainUuid
     * @return ChainsDtoResource
     */
    public function getChain(string $chainUuid): ChainsDtoResource
    {
        $this->checkUuid($chainUuid);

        $chain = ImagesProcessChain::query()->findOrFail($chainUuid);

        return new ChainsDtoResource($chain);
    }

    /**
     * Проверяет валидность типа изображения
     *
     * @param int $typeId
     * @return void
     */
    public function checkValidType(int $typeId): void
    {
        if (!in_array($typeId, ImageType::getDownloadableValues())) {
            $this->throwTypeNotSupport();
        }
    }

    /**
     * Выбрасывает исключение о неподдерживаемом типе изображения
     *
     * @return void
     */
    public function throwTypeNotSupport(): void
    {
        throw new RestException('Тип изображения не поддерживается');
    }
}
