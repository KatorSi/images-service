<?php

namespace App\Http\v1\Controllers;

use App\Http\v1\Requests\Images\CreateImagesRequest;
use App\Http\v1\Requests\Images\UpdateImageByIdRequest;
use App\Http\v1\Requests\Images\UpdateImageByTypeRequest;
use App\Http\v1\Resources\BaseResource;
use App\Http\v1\Resources\Chains\ChainsDtoResource;
use App\Http\v1\Resources\Images\ImagesDtoResource;
use App\Http\v1\Resources\Images\ImagesListResourceDto;
use App\Http\v1\Resources\Images\ImagesProcessJobResource;
use App\Http\v1\Responses\Response;
use App\Http\v1\Services\ImagesService;
use OpenApi\Attributes as OA;
use Throwable;

class ImagesController extends Controller
{
    /** @var ImagesService */
    private ImagesService $imagesService;

    /**
     * Конструктор контроллера изображений
     *
     */
    public function __construct(ImagesService $imagesService)
    {
        $this->imagesService = $imagesService;
    }

    #[OA\Post(
        path: '/v1/images',
        summary: 'Загрузить новое изображение',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/CreateImagesRequest')
        ),
        tags: ['Images'],
        responses: [
            new OA\Response(
                response: Response::HTTP_CREATED,
                description: 'Успешное создание задач на загрузку изображений',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'message',
                                    type: 'string',
                                    example: 'Задача на загрузку изображений успешно созданы',
                                ),
                            ]
                        ),
                        new OA\Schema(
                            ref: '#/components/schemas/ImagesProcessJobResource'
                        ),
                    ],
                ),
            ),
            new OA\Response(
                response: Response::HTTP_BAD_REQUEST,
                description: 'Ошибка запроса',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            properties: [
                                new OA\Property(property: 'success', type: 'boolean', example: false),
                                new OA\Property(property: 'code', type: 'string', example: Response::HTTP_BAD_REQUEST),
                                new OA\Property(property: 'message', type: 'string', example: 'Ошибка запроса'),
                            ],
                        ),
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                    ]
                )
            ),
        ]
    )]
    /**
     * Метод создания/загрузки изображения
     *
     * @param CreateImagesRequest $request
     * @return Response
     *
     * @throws Throwable
     */
    public function create(CreateImagesRequest $request): Response
    {
        return new Response(
            new ImagesProcessJobResource($this->imagesService->create($request)),
            status: Response::HTTP_CREATED,
            message: 'Задача на загрузку изображений успешно создана'
        );
    }

    #[OA\Patch(
        path: '/v1/images/{uuid}',
        summary: 'Обновление изображения',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UpdateImageByIdRequest')
        ),
        tags: ['Images'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/ImageUuid'),
        ],
        responses: [
            new OA\Response(
                response: Response::HTTP_CREATED,
                description: 'Задания на обновление изображений успешно созданы',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'message',
                                    type: 'string',
                                    example: 'Задания на обновление изображений успешно созданы'
                                ),
                            ]
                        ),
                        new OA\Schema(ref: '#/components/schemas/ImagesProcessJobResource'),
                    ],
                ),
            ),
            new OA\Response(
                response: Response::HTTP_BAD_REQUEST,
                description: 'Ошибка запроса',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            properties: [
                                new OA\Property(property: 'success', type: 'boolean', example: false),
                                new OA\Property(property: 'code', type: 'string', example: Response::HTTP_BAD_REQUEST),
                                new OA\Property(property: 'message', type: 'string', example: 'Ошибка запроса'),
                            ],
                        ),
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                    ]
                )
            ),
        ]
    )]
    /**
     * Метод обновления конкретного изображения
     *
     * @param string $uuid
     * @param UpdateImageByIdRequest $request
     * @return Response
     * @throws Throwable
     */
    public function update(string $uuid, UpdateImageByIdRequest $request): Response
    {
        return new Response(
            new ImagesProcessJobResource($this->imagesService->update($uuid, $request)),
            message: 'Задача на обновление изображения успешно создана'
        );
    }

    #[OA\Put(
        path: '/v1/images/{productId}/{typeId}',
        summary: 'Обновление всех изображений товара конкретного типа',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UpdateImageByTypeRequest')
        ),
        tags: ['Images'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/TypeId'),
            new OA\Parameter(ref: '#/components/parameters/ProductUuid'),
        ],
        responses: [
            new OA\Response(
                response: Response::HTTP_CREATED,
                description: 'Задания на обновление изображений успешно созданы',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'message',
                                    type: 'string',
                                    example: 'Задания на обновление изображений успешно созданы'
                                ),
                            ]
                        ),
                        new OA\Schema(ref: '#/components/schemas/ImagesProcessJobResource'),
                    ],
                ),
            ),
            new OA\Response(
                response: Response::HTTP_BAD_REQUEST,
                description: 'Ошибка запроса',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            properties: [
                                new OA\Property(property: 'success', type: 'boolean', example: false),
                                new OA\Property(property: 'code', type: 'string', example: Response::HTTP_BAD_REQUEST),
                                new OA\Property(property: 'message', type: 'string', example: 'Ошибка запроса'),
                            ],
                        ),
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                    ]
                )
            ),
        ]
    )]
    /**
     * Метод обновления изображений товара конкретного типа
     *
     * @param string $productId
     * @param int $typeId
     * @param UpdateImageByTypeRequest $request
     * @return Response
     * @throws Throwable
     */
    public function updateAll(string $productId, int $typeId, UpdateImageByTypeRequest $request): Response
    {
        return new Response(
            new ImagesProcessJobResource($this->imagesService->updateAll($productId, $typeId, $request)),
            message: 'Задача на обновление изображений успешно создана'
        );
    }

    #[OA\Delete(
        path: '/v1/images/{uuid}',
        summary: 'Удалить изображение',
        tags: ['Images'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/ImageUuid'),
        ],
        responses: [
            new OA\Response(
                response: Response::HTTP_OK,
                description: 'Изображение успешно удалено',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'message',
                                    type: 'string',
                                    example: 'Изображение успешно удалено'
                                ),
                            ]
                        ),
                        new OA\Schema(ref: '#/components/schemas/ImagesDtoResource'),
                    ]
                )
            ),
            new OA\Response(
                response: Response::HTTP_BAD_REQUEST,
                description: 'Ошибка запроса',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            properties: [
                                new OA\Property(property: 'success', type: 'boolean', example: false),
                                new OA\Property(property: 'code', type: 'string', example: Response::HTTP_BAD_REQUEST),
                                new OA\Property(property: 'message', type: 'string', example: 'Ошибка запроса'),
                            ],
                        ),
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                    ]
                )
            ),
        ],
    )]
    /**
     * Метод для удаления изображения
     *
     * @param string $uuid
     * @return Response
     * @throws Throwable
     */
    public function delete(string $uuid): Response
    {
        return new Response(
            new ImagesDtoResource($this->imagesService->delete($uuid)),
            message: 'Изображение успешно удалено'
        );
    }

    #[OA\Delete(
        path: '/v1/images/{productId}/{typeId}',
        summary: 'Удалить изображения конкретного товара по типу',
        tags: ['Images'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/ProductUuid'),
            new OA\Parameter(ref: '#/components/parameters/TypeId'),
        ],
        responses: [
            new OA\Response(
                response: Response::HTTP_OK,
                description: 'Изображения успешно удалены',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'message',
                                    type: 'string',
                                    example: 'Изображения успешно удалены'
                                ),
                            ]
                        ),
                        new OA\Schema(ref: '#/components/schemas/ImagesDtoResource'),
                    ]
                )
            ),
            new OA\Response(
                response: Response::HTTP_BAD_REQUEST,
                description: 'Ошибка запроса',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            properties: [
                                new OA\Property(property: 'success', type: 'boolean', example: false),
                                new OA\Property(property: 'code', type: 'string', example: Response::HTTP_BAD_REQUEST),
                                new OA\Property(property: 'message', type: 'string', example: 'Ошибка запроса'),
                            ],
                        ),
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                    ]
                )
            ),
        ],
    )]
    /**
     * Метод удаления всех изображений товара конкретного типа
     *
     * @param string $productUuid
     * @param int $typeId
     * @return Response
     * @throws Throwable
     */
    public function deleteAll(string $productUuid, int $typeId): Response
    {
        return new Response(
            new ImagesDtoResource($this->imagesService->deleteAll($productUuid, $typeId)),
            message: 'Изображения успешно удалены'
        );
    }

    #[OA\Get(
        path: '/v1/images/{uuid}',
        summary: 'Найти изображение по его uuid',
        tags: ['Images'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/ImageUuid'),
        ],
        responses: [
            new OA\Response(
                response: Response::HTTP_OK,
                description: 'OK',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'body',
                                    ref: '#/components/schemas/GetImageResponseDTO',
                                    type: 'object',
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: Response::HTTP_BAD_REQUEST,
                description: 'Ошибка запроса',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            properties: [
                                new OA\Property(property: 'success', type: 'boolean', example: false),
                                new OA\Property(property: 'code', type: 'string', example: Response::HTTP_BAD_REQUEST),
                                new OA\Property(property: 'message', type: 'string', example: 'Ошибка запроса'),
                            ],
                        ),
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                    ]
                )
            ),
        ]
    )]
    /**
     * Метод выдачи конкретного изображения
     *
     * @param string $uuid
     * @return Response
     */
    public function get(string $uuid): Response
    {
        return new Response(
            new BaseResource($this->imagesService->get($uuid)),
        );
    }

    #[OA\Get(
        path: '/v1/images/{productId}/{typeId}',
        summary: 'Найти все изображения товара по типу',
        tags: ['Images'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/ProductUuid'),
            new OA\Parameter(ref: '#/components/parameters/TypeId'),
        ],
        responses: [
            new OA\Response(
                response: Response::HTTP_OK,
                description: 'OK',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'body',
                                    ref: '#/components/schemas/ImagesListResourceDto',
                                    type: 'object',
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: Response::HTTP_BAD_REQUEST,
                description: 'Ошибка запроса',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            properties: [
                                new OA\Property(property: 'success', type: 'boolean', example: false),
                                new OA\Property(property: 'code', type: 'string', example: Response::HTTP_BAD_REQUEST),
                                new OA\Property(property: 'message', type: 'string', example: 'Ошибка запроса'),
                            ],
                        ),
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                    ]
                )
            ),
        ]
    )]
    /**
     * Метод выдачи изображений товара конкретного типа
     *
     * @param string $productUuid
     * @param int $typeId
     * @return Response
     */
    public function getAll(string $productUuid, int $typeId): Response
    {
        return new Response(
            new ImagesListResourceDto($this->imagesService->getAll($productUuid, $typeId)),
        );
    }

    #[OA\Get(
        path: '/v1/images/chain/{chainUuid}',
        summary: 'Найти цепочку заданий',
        tags: ['Images'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/ChainUuid'),
        ],
        responses: [
            new OA\Response(
                response: Response::HTTP_OK,
                description: 'OK',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'body',
                                    ref: '#/components/schemas/ChainsDtoResource',
                                    type: 'object',
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: Response::HTTP_BAD_REQUEST,
                description: 'Ошибка запроса',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            properties: [
                                new OA\Property(property: 'success', type: 'boolean', example: false),
                                new OA\Property(property: 'code', type: 'string', example: Response::HTTP_BAD_REQUEST),
                                new OA\Property(property: 'message', type: 'string', example: 'Ошибка запроса'),
                            ],
                        ),
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                    ]
                )
            ),
        ]
    )]
    /**
     * Метод выдачи информации о цепочке заданий
     *
     * @param string $chainUuid
     * @return Response
     */
    public function getChain(string $chainUuid): Response
    {
        return new Response(
            new ChainsDtoResource($this->imagesService->getChain($chainUuid)),
        );
    }
}
