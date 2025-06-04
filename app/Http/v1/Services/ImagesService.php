<?php

namespace App\Http\v1\Services;

use App\Http\v1\Dto\ImageDto;
use App\Http\v1\Exceptions\BadRequestException;
use App\Http\v1\Helpers\ImagePathGenerator;
use App\Http\v1\Requests\Images\UpdateImagesRequest;
use App\Models\Images;
use App\Models\Products;
use App\Traits\CheckUuidTrait;
use Throwable;

class ImagesService
{
    use CheckUuidTrait;

    private ImagePathGenerator $imagePathGenerator;

    private ImageProcessorService $imageProcessorService;

    public function construct(ImagePathGenerator $imagePathGenerator, ImageProcessorService $imageProcessorService): void
    {
        $this->imagePathGenerator = $imagePathGenerator;
        $this->imageProcessorService = $imageProcessorService;
    }

    /**
     * Создает/загружает изображение
     *
     * @param ImageDto $dto
     * @return Images
     *
     * @throws Throwable
     */
    public function create(ImageDto $dto): Images
    {
        $imageNumber = $this->imagePathGenerator->getNextImageNumber($dto->uuid, $dto->typeId, $dto->name);
    }

    /**
     * Обновление изображения
     *
     * @param int $id
     * @param UpdateImagesRequest $request
     * @return Images
     */
    public function update(int $id, UpdateImagesRequest $request): Images
    {
        $this->checkUuid($id);

        $product = Products::query()->where('id', $id)->notDeleted()->first();
        if (!$product) {
            $this->throwNotFoundImage();
        }
        $product->updateOrFail($request->toArray());

        return $product;
    }

    /**
     * Удаление изображение
     *
     * @param int $id
     * @return Images
     */
    public function delete(int $id): Images
    {
        $this->checkUuid($id);

        $image = Images::query()->findOrFail($id);
        $image->deletedAt = time();
        $image->save();

        return $image;
    }

    /**
     * Получение изображения товара (исходника)
     *
     * @param int $id
     * @return Images
     */
    public function get(int $id): Images
    {
        $this->checkUuid($id);

        // заменить число типа на константу
        $image = Images::query()
            ->where('product_id', $id)
            ->where('type_id', 1)
            ->notDeleted()
            ->first();
        if (!$image) {
            $this->throwNotFoundImage();
        }

        return $image;
    }

    /**
     * Обработка изображения заданием
     *
     * @param string $uuid
     * @param string $tempPath
     * @return void
     */
    public function processImage(string $uuid, string $tempPath): void
    {
        $image = Images::query()->findOrFail($uuid);
        $product = $image->product;
        $this->imageProcessorService->processImage();
    }

    /**
     * Возвращает dto изображения
     *
     * @param Images $image
     * @return ImageDto
     */
    public function buildImageDto(Images $image): ImageDto
    {
        return new ImageDto(
            uuid: $image->id,
            name: $image->name,
            path: $image->path,
            typeId: $image->typeId,
            productId: $image->productId,
            mimeType: $image->mimeType,
            size: $image->size,
        );
    }

    /**
     * Изображение существует
     *
     * @return BadRequestException
     */
    public function throwImageExists(): BadRequestException
    {
        throw new BadRequestException('Изображение уже существует', 409);
    }

    /**
     * Изображение отсутствует
     *
     * @return BadRequestException
     */
    public function throwNotFoundImage(): BadRequestException
    {
        throw new BadRequestException('Изображение отсутствует', 404);
    }
}
