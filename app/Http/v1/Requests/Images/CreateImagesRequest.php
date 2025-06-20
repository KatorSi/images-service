<?php

namespace App\Http\v1\Requests\Images;

use OpenApi\Attributes as OA;

/**
 * Запрос на создание(загрузку) нового изображения
 *
 * @property string $productId
 * @property int $typeId
 * @property array<int, mixed> $images
 */
#[OA\Schema(
    title: 'CreateImagesRequest',
    required: [
        'productId',
        'typeId',
        'images',
    ],
    xml: new OA\Xml(name: 'Create images request')
)]
class CreateImagesRequest extends ImagesRequest
{
    /**
     * Список правил валидации для запроса.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'productId' => 'required|uuid',
            'typeId' => 'required|int',
            'images' => 'required|array|min:1',
            'images.*' => 'file|mimes:jpeg,jpg,png|max:5120',
        ];
    }
}
