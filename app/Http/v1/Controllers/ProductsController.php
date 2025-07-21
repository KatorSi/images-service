<?php

namespace App\Http\v1\Controllers;

use App\Http\v1\Requests\ListRequest;
use App\Http\v1\Requests\Products\CreateProductsRequest;
use App\Http\v1\Requests\Products\UpdateProductsRequest;
use App\Http\v1\Resources\Products\ProductsListResource;
use App\Http\v1\Resources\Products\ProductsResource;
use App\Http\v1\Responses\Response;
use App\Http\v1\Responses\WrapResponse;
use App\Http\v1\Services\ProductsService;
use OpenApi\Attributes as OA;
use Throwable;

class ProductsController extends Controller
{
    /** @var ProductsService */
    private ProductsService $productService;

    /** @var string */
    public const string MESSAGE_NOT_FOUND = 'Товар не найден';

    /**
     * Конструктор контроллера продуктов
     *
     * @param ProductsService $productService
     */
    public function __construct(ProductsService $productService)
    {
        $this->productService = $productService;
    }

    /**
     * Метод получения списка продуктов
     *
     * @param ListRequest $request
     * @return Response
     */
    #[OA\Get(
        path: '/v1/products',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'page',
                description: 'Номер страницы в списке продуктов',
                in: 'query',
            ),
        ],
        responses: [
            new OA\Response(
                response: Response::HTTP_OK,
                description: 'Список продуктов',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: WrapResponse::class),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'body',
                                    ref: ProductsListResource::class,
                                    type: 'object',
                                ),
                                new OA\Property(
                                    property: 'message',
                                    example: 'Товары получены'
                                ),
                            ]
                        ),
                    ]
                ),
            ),
            new OA\Response(
                response: Response::HTTP_NOT_FOUND,
                description: 'Not Found. Товар не найден',
                content: new OA\JsonContent(
                    ref: WrapResponse::class,
                    example: [
                        'success' => false,
                        'code' => Response::HTTP_NOT_FOUND,
                        'message' => ProductsController::MESSAGE_NOT_FOUND,
                    ]
                ),
            ),
        ]
    )]
    public function list(ListRequest $request): Response
    {
        return new Response(
            new ProductsListResource($this->productService->list($request)),
            status: Response::HTTP_OK,
        );
    }

    /**
     * Метод создания продукта
     *
     * @param CreateProductsRequest $request
     * @return Response
     *
     * @throws Throwable
     */
    #[OA\Post(
        path: '/v1/products',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: CreateProductsRequest::class)
        ),
        tags: ['Products'],
        responses: [
            new OA\Response(
                response: Response::HTTP_CREATED,
                description: 'Created. Товар создан',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: WrapResponse::class),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'body',
                                    ref: ProductsResource::class,
                                ),
                                new OA\Property(
                                    property: 'message',
                                    example: 'Товар успешно создан'
                                ),
                                new OA\Property(
                                    property: 'code',
                                    example: Response::HTTP_CREATED
                                ),
                            ]
                        ),
                    ],
                )
            ),
            new OA\Response(
                response: Response::HTTP_FORBIDDEN,
                description: 'Forbidden. Нет прав на выполнение операции',
                content: new OA\JsonContent(
                    ref: WrapResponse::class,
                    example: [
                        'success' => false,
                        'code' => Response::HTTP_FORBIDDEN,
                        'message' => 'Нет прав на выполнение операции',
                    ]
                )
            ),
            new OA\Response(
                response: Response::HTTP_CONFLICT,
                description: 'Conflict. Товар уже существует',
                content: new OA\JsonContent(
                    ref: WrapResponse::class,
                    example: [
                        'success' => false,
                        'code' => Response::HTTP_CONFLICT,
                        'message' => 'Товар уже существует',
                    ]
                )
            ),
        ]
    )]
    public function create(CreateProductsRequest $request): Response
    {
        return new Response(
            new ProductsResource($this->productService->create($request)),
            status: Response::HTTP_CREATED,
            message: 'Товар успешно создан'
        );
    }

    /**
     * Метод обновления продукта
     *
     * @param string $id
     * @param UpdateProductsRequest $request
     * @return Response
     */
    #[OA\Patch(
        path: '/v1/products/{id}',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: UpdateProductsRequest::class
            )
        ),
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'ИД товара',
                in: 'path',
                required: true,
                example: '01970c53-96e3-72a4-b12f-6e258439321f',
            ),
        ],
        responses: [
            new OA\Response(
                response: Response::HTTP_OK,
                description: 'Updated. Товар обновлен',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: WrapResponse::class),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'body',
                                    ref: ProductsResource::class,
                                ),
                                new OA\Property(
                                    property: 'message',
                                    example: 'Товар успешно изменен'
                                ),
                            ]
                        ),
                    ],
                )
            ),
            new OA\Response(
                response: Response::HTTP_FORBIDDEN,
                description: 'Forbidden. Нет прав на выполнение операции',
                content: new OA\JsonContent(
                    ref: WrapResponse::class,
                    example: [
                        'success' => false,
                        'code' => Response::HTTP_FORBIDDEN,
                        'message' => 'Нет прав на выполнение операции',
                    ]
                )
            ),
            new OA\Response(
                response: Response::HTTP_NOT_FOUND,
                description: 'Not Found. Товар не найден',
                content: new OA\JsonContent(
                    ref: WrapResponse::class,
                    example: [
                        'success' => false,
                        'code' => Response::HTTP_NOT_FOUND,
                        'message' => ProductsController::MESSAGE_NOT_FOUND,
                    ]
                )
            ),
        ]
    )]
    public function update(string $id, UpdateProductsRequest $request): Response
    {
        return new Response(
            new ProductsResource($this->productService->update($id, $request)),
            status: Response::HTTP_OK,
            message: 'Товар успешно обновлен'
        );
    }

    /**
     * Метод удаления продукта
     *
     * @param string $id
     * @return Response
     */
    #[OA\Delete(
        path: '/v1/products/{id}',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Идентификатор товара на удаление',
                in: 'path',
                required: true
            ),
        ],
        responses: [
            new OA\Response(
                response: Response::HTTP_OK,
                description: 'Deleted. Товар удален',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: WrapResponse::class),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'body',
                                    ref: ProductsResource::class,
                                ),
                                new OA\Property(
                                    property: 'message',
                                    example: 'Товар успешно удален'
                                ),
                            ]
                        ),
                    ],
                )
            ),
            new OA\Response(
                response: Response::HTTP_FORBIDDEN,
                description: 'Forbidden. Нет прав на выполнение операции',
                content: new OA\JsonContent(
                    ref: WrapResponse::class,
                    example: [
                        'success' => false,
                        'code' => Response::HTTP_FORBIDDEN,
                        'message' => 'Нет прав на выполнение операции',
                    ]
                )
            ),
            new OA\Response(
                response: Response::HTTP_NOT_FOUND,
                description: 'Not Found. Товар не найден',
                content: new OA\JsonContent(
                    ref: WrapResponse::class,
                    example: [
                        'success' => false,
                        'code' => Response::HTTP_NOT_FOUND,
                        'message' => ProductsController::MESSAGE_NOT_FOUND,
                    ]
                )
            ),
        ]
    )]
    public function delete(string $id): Response
    {
        return new Response(
            new ProductsResource($this->productService->delete($id)),
            status: Response::HTTP_OK,
            message: 'Товар успешно удален'
        );
    }

    /**
     * Метод получения конкретного продукта
     *
     * @param string $id
     * @return Response
     */
    #[OA\Get(
        path: '/v1/products/{id}',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Идентификатор товара',
                in: 'path',
                required: true,
            ),
        ],
        responses: [
            new OA\Response(
                response: Response::HTTP_OK,
                description: 'OK. Товар найден',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: WrapResponse::class),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'body',
                                    type: 'array',
                                    items: new OA\Items(
                                        ref: ProductsResource::class,
                                    )
                                ),
                                new OA\Property(
                                    property: 'message',
                                    example: 'Товар найден'
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: Response::HTTP_FORBIDDEN,
                description: 'Forbidden. Нет прав на выполнение операции',
                content: new OA\JsonContent(
                    ref: WrapResponse::class,
                    example: [
                        'success' => false,
                        'code' => Response::HTTP_FORBIDDEN,
                        'message' => 'Нет прав на выполнение операции',
                    ]
                ),
            ),
            new OA\Response(
                response: Response::HTTP_NOT_FOUND,
                description: 'Not Found. Ресурс не найден',
                content: new OA\JsonContent(
                    ref: WrapResponse::class,
                    example: [
                        'success' => false,
                        'code' => Response::HTTP_NOT_FOUND,
                        'message' => ProductsController::MESSAGE_NOT_FOUND,
                    ]
                ),
            ),
        ],
    )]
    public function get(string $id): Response
    {
        return new Response(
            new ProductsResource($this->productService->get($id)),
            status: Response::HTTP_OK,
        );
    }
}
