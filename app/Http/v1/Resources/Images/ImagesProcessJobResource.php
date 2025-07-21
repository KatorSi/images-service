<?php

namespace App\Http\v1\Resources\Images;

use App\Http\v1\Resources\BaseResource;
use App\Http\v1\Responses\Response;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * Ресурс для возврата информации о задании обработки изображений
 */
#[OA\Schema(
    schema: 'ImagesProcessJobResource',
    title: 'ImagesProcessJobResource',
    description: 'Ответ о результате создания задач по обработке изображений',
    properties: [
        new OA\Property(
            property: 'body',
            properties: [
                new OA\Property(
                    property: 'chainUuid',
                    description: 'Идентификатор цепочки заданий',
                    type: 'string',
                    example: '26641701-5351-40c9-8d89-737f457987a8'
                ),
                new OA\Property(
                    property: 'productUuid',
                    description: 'Идентификатор товара',
                    type: 'string',
                    example: '01973507-58d1-7338-b3da-e6bcf7fab4ce'
                ),
                new OA\Property(
                    property: 'typeId',
                    description: 'Тип изображений',
                    type: 'int',
                    example: 3
                ),
            ],
            type: 'object'
        ),
    ],
    xml: new OA\Xml(name: 'ImagesProcessJobResource')
)]
class ImagesProcessJobResource extends BaseResource
{
    /**
     * Возвращает сообщение об успешном создании задачи
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        $resource = $this->resource;

        return [
            'chainUuid' => $resource->chainUuid,
            'productId' => $resource->productId,
            'typeId' => $resource->typeId,
        ];
    }
}
