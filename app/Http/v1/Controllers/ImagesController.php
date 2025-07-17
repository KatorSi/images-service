<?php

namespace App\Http\v1\Controllers;

use App\Http\v1\Requests\Images\CreateImagesRequest;
use App\Http\v1\Requests\Images\UpdateImageByIdRequest;
use App\Http\v1\Requests\Images\UpdateImageByTypeRequest;
use App\Http\v1\Resources\BaseResource;
use App\Http\v1\Resources\Images\ImagesDtoResource;
use App\Http\v1\Resources\Images\ImagesListResource;
use App\Http\v1\Resources\Images\ImagesProcessJobResource;
use App\Http\v1\Resources\Images\ImagesResource;
use App\Http\v1\Responses\Response;
use App\Http\v1\Services\ImagesService;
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
