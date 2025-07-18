<?php

namespace App\Http\v1\Controllers;

use App\Http\v1\Requests\Images\CreateImagesRequest;
use App\Http\v1\Requests\Images\UpdateImageByIdRequest;
use App\Http\v1\Requests\Images\UpdateImageByTypeRequest;
use App\Http\v1\Resources\BaseResource;
use App\Http\v1\Resources\Images\ImagesDtoResource;
use App\Http\v1\Resources\Images\ImagesListResource;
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
                        new OA\Schema(ref: '#/components/schemas/WrapResponse'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(property: 'code', type: 'int', example: Response::HTTP_CREATED),
                                new OA\Property(property: 'message', example: 'Задачи на загрузку изображений созданы'),
                            ]
                        ),
                        new OA\Schema(ref: '#/components/schemas/ImagesProcessJobResource'),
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

    /**
     * Метод обновления конкретного изображения
     *
     * @param string $uuid
     * @param UpdateImageByIdRequest $request
     * @return Response
     */
    public function update(string $uuid, UpdateImageByIdRequest $request): Response
    {
        return new Response(
            new ImagesProcessJobResource($this->imagesService->update($uuid, $request)),
            message: 'Задача на обновление изображения успешно создана'
        );
    }

    /**
     * Метод обновления изображений товара конкретного типа
     *
     * @param int $typeId
     * @param UpdateImageByTypeRequest $request
     * @return Response
     */
    public function updateAll(int $typeId, UpdateImageByTypeRequest $request): Response
    {
        return new Response(
            new ImagesProcessJobResource($this->imagesService->updateAll($typeId, $request)),
            message: 'Задача на обновление изображений успешно создана'
        );
    }

    /**
     * Метод для удаления изображения
     *
     * @param string $uuid
     * @return Response
     */
    public function delete(string $uuid): Response
    {
        return new Response(
            new ImagesDtoResource($this->imagesService->delete($uuid)),
            message: 'Изображение успешно удалено'
        );
    }

    /**
     * Метод удаления всех изображений товара конкретного типа
     *
     * @param string $productUuid
     * @param int $typeId
     * @return Response
     */
    public function deleteAll(string $productUuid, int $typeId): Response
    {
        return new Response(
            new ImagesDtoResource($this->imagesService->deleteAll($productUuid, $typeId)),
            message: 'Изображения успешно удалены'
        );
    }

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
            new ImagesListResource($this->imagesService->getAll($productUuid, $typeId)),
        );
    }
}
