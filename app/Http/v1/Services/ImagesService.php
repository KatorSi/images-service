<?php

namespace App\Http\v1\Services;

use App\Http\v1\Exceptions\BadRequestException;
use App\Http\v1\Requests\Images\CreateImagesRequest;
use App\Http\v1\Requests\Images\UpdateImagesRequest;
use App\Models\Images;
use App\Models\Products;
use App\Traits\CheckUuidTrait;
use Throwable;

class ImagesService
{
    use CheckUuidTrait;

    /**
     * Создает/загружает изображение
     *
     * @param CreateImagesRequest $request
     * @return Images
     * @throws Throwable
     */
    public function create(CreateImagesRequest $request): Images
    {
        $imageExists = Images::query()->where('name', $request->name)->notDeleted()->exists();
        if ($imageExists) {
            $this->throwImageExists();
        }

        $image = new Images($request->toArray());
        $image->saveOrFail();

        return $image;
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
     * Получение конкретного изображения
     *
     * @param int $id
     * @return Images
     */
    public function get(int $id): Images
    {
        $this->checkUuid($id);

        $image = Images::query()->where('id', $id)->notDeleted()->first();
        if (!$image) {
            $this->throwNotFoundImage();
        }
        return $image;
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
