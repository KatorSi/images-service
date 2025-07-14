<?php

namespace App\Http\v1\Requests\Images;

use Illuminate\Foundation\Http\FormRequest;
use OpenApi\Attributes as OA;

#[OA\Schema(
    title: 'ImagesRequest',
    xml: new OA\Xml(name: 'Images request')
)]
class ImagesRequest extends FormRequest
{
    /** @var int */
    public int $maxSizeKb = 5120;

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
     * Определяет, авторизован ли пользователь для выполнения этого запроса.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @var bool */
    public $stopOnFirstFailure = true;
}
