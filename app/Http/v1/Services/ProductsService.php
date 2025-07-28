<?php

namespace App\Http\v1\Services;

use App\Http\v1\Exceptions\BadRequestException;
use App\Http\v1\Requests\ListRequest;
use App\Http\v1\Requests\Products\CreateProductsRequest;
use App\Http\v1\Requests\Products\UpdateProductsRequest;
use App\Models\Products;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Throwable;

class ProductsService
{
    /**
     * Возвращает список товаров
     *
     * @param ListRequest $request
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function list(ListRequest $request, int $perPage = 100): LengthAwarePaginator
    {
        return Products::query()
            ->notDeleted()
            ->paginate(
                $perPage,
                ['*'],
                'page',
                $request->page ?? 1
            );
    }

    /**
     * Создает новый товар
     *
     * @param CreateProductsRequest $request
     * @return Products
     *
     * @throws Throwable
     */
    public function create(CreateProductsRequest $request): Products
    {
        $productExists = Products::query()->where('name', $request->name)->notDeleted()->exists();
        if ($productExists) {
            $this->throwProductExists();
        }

        $product = Products::create($request->toArray()); // new Products($request->toArray());
        $product->saveOrFail();

        return $product->setRawAttributes($product->getOriginal());
    }

    /**
     * Обновляет данные существующего товара
     *
     * @param string $uuid
     * @param UpdateProductsRequest $request
     * @return Products
     */
    public function update(string $uuid, UpdateProductsRequest $request): Products
    {
        $this->checkUuid($uuid);

        $product = Products::query()->where('uuid', $uuid)->notDeleted()->first();
        if (!$product) {
            $this->throwNotFoundProduct();
        }
        $product->updateOrFail($request->toArray());

        return $product;
    }

    /**
     * Удаляет товар
     *
     * @param string $uuid
     * @return Products
     */
    public function delete(string $uuid): Products
    {
        $this->checkUuid($uuid);

        $product = Products::query()->findOrFail($uuid);
        $product->deletedAt = time();
        $product->save();

        return $product;
    }

    /**
     * Возвращает данные существующего товара
     *
     * @param string $uuid
     * @return Products
     */
    public function get(string $uuid): Products
    {
        $this->checkUuid($uuid);

        $product = Products::query()->where('uuid', $uuid)->notDeleted()->first();
        if (!$product) {
            $this->throwNotFoundProduct();
        }

        return $product;
    }

    /**
     * Проверка uuid на валидность
     *
     * @param string $uuid
     * @return void
     */
    public function checkUuid(string $uuid): void
    {
        if (!Str::isUuid($uuid)) {
            $this->throwInvalidUuid();
        }
    }

    /**
     * Ошибка дублирования товара
     *
     * @return BadRequestException
     */
    public function throwProductExists(): BadRequestException
    {
        throw new BadRequestException('Такой товар уже существует', 409);
    }

    /**
     * Ошибка поиска товара
     *
     * @return BadRequestException
     */
    public function throwNotFoundProduct(): BadRequestException
    {
        throw new BadRequestException('Товар не найден', 404);
    }

    /**
     * Ошибка невалидного uuid
     *
     * @return BadRequestException
     */
    public function throwInvalidUuid(): BadRequestException
    {
        throw new BadRequestException('Передан невалидный uuid', 400);
    }
}
