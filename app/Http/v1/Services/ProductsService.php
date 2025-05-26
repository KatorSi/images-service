<?php

namespace App\Http\v1\Services;

use App\Http\v1\Exceptions\BadRequestException;
use App\Http\v1\Requests\ListRequest;
use App\Http\v1\Requests\Products\CreateProductsRequest;
use App\Http\v1\Requests\Products\UpdateProductsRequest;
use App\Models\Products;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Client\Request;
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
     * @throws Throwable
     */
    public function create(CreateProductsRequest $request): Products
    {
        $productExists = Products::query()->where('name', $request->name)->notDeleted()->exists();
        if ($productExists) {
            $this->throwProductExists();
        }

        $product = new Products($request->toArray());
        $product->saveOrFail();

        return $product->setRawAttributes($product->getOriginal());
    }

    /**
     * Обновляет данные существующего товара
     *
     * @param int $id
     * @param UpdateProductsRequest $request
     * @return Products
     */
    public function update(int $id, UpdateProductsRequest $request): Products
    {
        $product = Products::query()->where('id', $id)->notDeleted()->first();
        if (!$product) {
            $this->throwMissProduct();
        }
        $product->update(...$request->toArray());

        return $product;
    }

    /**
     * Удаляет товар
     *
     * @param int $id
     * @return Products
     */
    public function delete(int $id): Products
    {
        $product = Products::query()->findOrFail($id);
        $product->deletedAt = time();
        $product->save();

        return $product;
    }

    /**
     * Возвращает данные существующего товара
     *
     * @param int $id
     * @return Products
     */
    public function get(int $id): Products
    {
        $product = Products::query()->where('id', $id)->notDeleted()->first();
        if (!$product) {
            $this->throwMissProduct();
        }
        return $product;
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
    public function throwMissProduct(): BadRequestException
    {
        throw new BadRequestException('Товар не найден', 404);
    }
}
