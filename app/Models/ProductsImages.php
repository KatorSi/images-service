<?php

namespace App\Models;

use OpenApi\Attributes as OA;

/**
 * Модель связи изображений с товаром
 *
 * @property string $id
 * @property string $productId
 * @property int $typeId
 * @property string $imageId
 * @property int $createdAt
 * @property int $updatedAt
 * @property int $deletedAt
 */
#[OA\Schema(
    title: 'Products images Model',
    xml: new OA\Xml(name: 'ProductsImages')
)]
class ProductsImages extends BaseModel
{
    #[OA\Property(
        property: 'id',
        description: 'Идентификатор связи изображения с товаром',
        type: 'uuid',
        example: '01970c53-96e3-72a4-b12f-6e258439321f'
    )]
    #[OA\Property(
        property: 'productId',
        description: 'Идентификатор привязанного товара',
        type: 'string',
        example: '550e8400-e29b-41d4-a716-446655440000',
    )]
    #[OA\Property(
        property: 'typeId',
        description: 'Идентификатор типа изображения',
        type: 'integer',
        example: 1,
    )]
    #[OA\Property(
        property: 'imageId',
        description: 'Идентификатор изображения',
        type: 'string',
        example: '550e8400-e29b-41d4-a716-446655440000'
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
     * Название таблицы в БД
     */
    protected $table = 'products_images';

    /** @var array<int, string> */
    protected $guarded = [];
}
