<?php

namespace App\Http\v1\Controllers;

use App\Http\v1\Requests\BaseFormRequest;
use App\Http\v1\Responses\Response;
use App\Http\v1\Services\ProductService;

class ProductController extends Controller
{

    private ProductService $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    /**
     * @param BaseFormRequest $request
     * @return Response
     */
    public function list(BaseFormRequest $request): Response
    {
        return new Response(
            $this->productService->list($request),
            status: Response::HTTP_OK,
        );
    }

    /**
     * @param BaseFormRequest $request
     * @return Response
     */
    public function create(BaseFormRequest $request): Response
    {
        return new Response(
            $this->productService->create($request),
            status: Response::HTTP_CREATED,
            message: 'Товар успешно создан'
        );
    }

    /**
     * @param int $id
     * @param BaseFormRequest $request
     * @return Response
     */
    public function update(int $id, BaseFormRequest $request): Response
    {
        return new Response(
            $this->productService->update($id, $request),
            status: Response::HTTP_OK,
            message: 'Товар успешно обновлен'
        );
    }

    /**
     * @param int $id
     * @return Response
     */
    public function delete(int $id): Response
    {
        return new Response(
            $this->productService->delete($id),
            status: Response::HTTP_OK,
            message: 'Товар успешно удален'
        );
    }

    /**
     * @param int $id
     * @return Response
     */
    public function get(int $id): Response
    {
        return new Response(
            $this->productService->get($id),
            status: Response::HTTP_OK,
        );
    }
}
