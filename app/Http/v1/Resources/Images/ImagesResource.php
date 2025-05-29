<?php

namespace App\Http\v1\Resources\Images;

use App\Http\v1\Resources\OneResource;
use App\Models\Images;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * Вывод данных об изображении
 *
 * @property string $id
 * @property string $name
 * @property string $productId
 * @property string $path
 * @property int $createdAt
 * @property int $updatedAt
 * @property int $deletedAt
 */
#[OA\Schema(
    title: 'Images Resource',
    description: 'Данные об изображении для ответа',
    xml: new OA\Xml(name: 'ImagesResource')
)]
class ImagesResource extends OneResource
{
    #[OA\Property(
        property: 'id',
        description: 'Идентификатор',
        type: 'uuid',
        example: '01970c53-96e3-72a4-b12f-6e258439321f',
    )]
    #[OA\Property(
        property: 'name',
        description: 'Название',
        type: 'string',
        example: 'фото на память.jpg'
    )]
    #[OA\Property(
        property: 'productId',
        description: 'Идентификатор привязанного товара',
        type: 'string',
        example: '550e8400-e29b-41d4-a716-446655440000',
    )]
    #[OA\Property(
        property: 'path',
        description: 'относительный путь до изображения',
        type: 'string',
        example: 'path/to/image/folder',
    )]
    #[OA\Property(
        property: 'createdAt',
        description: 'Дата создания товара',
        type: 'integer',
        example: 1747829746,
    )]
    #[OA\Property(
        property: 'updatedAt',
        description: 'Дата обновления товара',
        type: 'integer',
        example: 1747829746,
    )]
    #[OA\Property(
        property: 'deletedAt',
        description: 'Дата удаления товара',
        type: 'integer',
        example: null,
    )]
    /**
     * Преобразует ресурс в массив
     *
     * @param Request $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Images $imageData */
        $imageData = $this->resource;

        return [
            'id' => $imageData['id'],
            'name' => $imageData['name'],
            'productId' => $imageData['productId'],
            'path' => $imageData['path'],
            'createdAt' => $imageData['createdAt'],
            'updatedAt' => $imageData['updatedAt'],
            'deletedAt' => $imageData['deletedAt'],
        ];
    }
}
