<?php

namespace App\Http\v1\Controllers;

use App\Http\v1\Requests\BaseFormRequest;
use App\Http\v1\Responses\Response;
use App\Http\v1\Services\CategoryService;

class CategoryController extends Controller
{

    private CategoryService $categoryService;

    /**
     * Конструктор контроллера
     *
     * @param CategoryService $categoryService
     * @return void
     */
    public function __constructor(CategoryService $categoryService): void
    {
        $this->categoryService = $categoryService;
    }

    /**
     * Метод получения списка категорий
     *
     * @param BaseFormRequest $request
     * @return Response
     */
    public function list(BaseFormRequest $request): Response // ну и реквест отправить куда надо
    {
        return new Response(
            $this->categoryService->list(), // намутить ресурс
            true,
            Response::HTTP_OK,
            'Вот те лист'
        );
    } // в остальных аналогичная фигня

    /**
     * Метод создания категории
     *
     * @param BaseFormRequest $request
     * @return Response
     */
    public function create(BaseFormRequest $request): Response
    {
        return new Response(
            $this->categoryService->create($request),
            true,
            Response::HTTP_CREATED,
            'Я зделяль'
        );
    }

    /**
     * Метод обновления категории
     *
     * @param BaseFormRequest $request
     * @param int $id
     * @return Response
     */
    public function update(BaseFormRequest $request, int $id): Response
    {
        return new Response(
            $this->categoryService->update($request, $id),
            true,
            Response::HTTP_OK,
            'пятничный апдейт на месте'
        );
    }

    /**
     * Метод удаления категории
     *
     * @param int $id
     * @return Response
     */
    public function delete(int $id): Response
    {
        return new Response(
            $this->categoryService->delete($id),
            true,
            Response::HTTP_OK,
            'Минус три'
        );
    }

    /**
     * Метод для получения конкретной категории
     *
     * @param int $id
     * @return Response
     */
    public function get(int $id): Response
    {
        return new Response(
            $this->categoryService->get($id),
            true,
            Response::HTTP_OK,
            'Гена на'
        );
    }
}
