<?php

namespace App\Http\v1\Requests\Images;

use OpenApi\Attributes as OA;

/**
 * Запрос на обновление нового изображения
 *
 * @property string $name
 * @property string $productId
 * @property string $path
 */
#[OA\Schema(
    title: 'UpdateImagesRequest',
    required: [
        'name',
        'productId',
        'path',
    ],
    xml: new OA\Xml(name: 'Update images request')
)]
class UpdateImagesRequest extends ImagesRequest
{
    /**
     * Список правил валидации для запроса.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'productId' => 'required|uuid',
            'path' => 'required|string',
        ];
    }
}
