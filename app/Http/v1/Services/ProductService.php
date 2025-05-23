<?php

namespace App\Http\v1\Services;

use App\Model\Product;
use Illuminate\Http\Client\Request;

class ProductService
{

    /**
     * Возвращает список товаров
     *
     * @param Request $request
     * @return array
     */
    public function list(Request $request): array
    {
        return [];
    }

    /**
     * Создает новый товар
     *
     * @param Request $request
     * @return Product
     */
    public function create(Request $request): Product
    {
        return new Product(...$request->data());
    }

    /**
     * Обновляет данные существующего товара
     *
     * @param int $id
     * @param Request $request
     * @return Product
     */
    public function update(int $id, Request $request): Product
    {
        $product = Product::query()->findOrFail($id);
        $product->update(...$request->data());

        return $product;
    }

    /**
     * Удаляет товар
     *
     * @param int $id
     * @return Product
     */
    public function delete(int $id): Product
    {
        $product = Product::query()->findOrFail($id);
        $product->delete();

        return $product;
    }

    /**
     * Возвращает данные существующего товара
     *
     * @param int $id
     * @return Product
     */
    public function get(int $id): Product
    {
        return Product::query()->findOrFail($id);
    }
}
