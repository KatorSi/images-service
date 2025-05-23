<?php

namespace App\Http\v1\Services;

use App\Model\Category;

class CategoryService
{

    /**
     * Возвращает список категорий
     *
     * @return array
     */
    public function list(): array
    {
        return [];
    }

    /**
     * Создает новую категорию
     *
     * @param array $data
     * @return Category
     */
    public function create(array $data): Category
    {
        return new Category($data);
    }

    /**
     * Обновляет данные существующей категории
     *
     * @param int $id
     * @param array<string, mixed> $data
     * @return Category
     */
    public function update(int $id, array $data): Category
    {
        $category = Category::query()->findOrFail($id);
        $category->update($data);
        return $category;
    }

    /**
     * Удаляет категорию
     *
     * @param int $id
     * @return Category
     */
    public function delete(int $id): Category
    {
        $category = Category::query()->findOrFail($id);
        $category->delete();
        return $category;
    }

    /**
     * Возвращает данные конкретной категории
     *
     * @param int $id
     * @return Category
     */
    public function get(int $id): Category
    {
        return Category::query()->findOrFail($id);
    }
}
