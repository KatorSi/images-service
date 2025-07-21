<?php

namespace App\Http\v1\Resources\Images;

use App\Http\v1\Resources\BaseResource;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * Вывод данных об изображении
 *
 * @property string $chainUuid
 * @property string $productId
 * @property int $typeId
 * @property array $images
 */
#[OA\Schema(
    schema: 'ImagesDtoResource',
    title: 'Images DTO Resource',
    description: 'Данные о dto изображения для ответа',
    properties: [
        new OA\Property(
            property: 'body',
            properties: [
                new OA\Property(
                    property: 'productId',
                    type: 'string',
                    example: '01973507-58d1-7338-b3da-e6bcf7fab4ce'
                ),
                new OA\Property(
                    property: 'typeId',
                    type: 'int',
                    example: 3
                ),
                new OA\Property(
                    property: 'images',
                    type: 'array',
                    items: new OA\Items(
                        ref: '#/components/schemas/Images'
                    ),
                ),
            ],
            type: 'object'
        ),
    ],
    xml: new OA\Xml(name: 'ImagesDtoResource')
)]
class ImagesDtoResource extends BaseResource
{
    /**
     * Преобразует ресурс в массив
     *
     * @param Request $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $imageData = $this->resource;

        return [
            'productId' => $imageData->productId,
            'typeId' => $imageData->typeId,
            'images' => $imageData->images,
        ];
    }
}
