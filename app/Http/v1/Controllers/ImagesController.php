<?php

namespace App\Http\v1\Controllers;

use App\Http\v1\Requests\Images\CreateImagesRequest;
use App\Http\v1\Requests\Images\UpdateImageByIdRequest;
use App\Http\v1\Requests\Images\UpdateImageByTypeRequest;
use App\Http\v1\Requests\Images\UpdateImagesRequest;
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
     * Метод обновления изображений конкретного типа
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
     * @param int $id
     * @return Response
     */
    public function delete(int $id): Response
    {
        return new Response(
            new ImagesResource($this->imagesService->delete($id)),
            status: Response::HTTP_OK,
            message: 'Изображение успешно удалено'
        );
    }

    /**
     * Метод выдачи конкретного изображения
     *
     * @param int $id
     * @return Response
     */
    public function get(int $id): Response
    {
        return new Response(
            new ImagesResource($this->imagesService->get($id)),
            status: Response::HTTP_OK
        );
    }
}
