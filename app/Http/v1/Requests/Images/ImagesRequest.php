<?php

namespace App\Http\v1\Requests\Images;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use OpenApi\Attributes as OA;

/**
 * Базовый запрос к методам изображений
 *
 */
/*#[OA\Schema(
    schema: 'ImagesRequest',
    title: 'ImagesRequest',
    properties: [
        new OA\Property(
            property: 'typeId',
            description: 'Тип изображения',
            type: 'int',
            example: 3
        ),
        new OA\Property(
            property: 'productId',
            description: 'Идентификатор товара',
            type: 'string',
            example: '550e8400-e29b-41d4-a716-446655440000',
        ),
        new OA\Property(
            property: 'images',
            description: 'Массив изображений',
            type: 'array',
            items: new OA\Items(
                oneOf: [
                    new OA\Schema(
                        description: 'base64-строка',
                        type: 'string',
                        format: 'byte',
                    ),
                    new OA\Schema(
                        description: 'Файл отправленный через form-data',
                        type: 'string',
                        format: 'binary'
                    ),
                ]
            )
        ),
    ],
    xml: new OA\Xml(name: 'ImagesRequest')
)]*/
class ImagesRequest extends FormRequest
{
    #[OA\Parameter(
        parameter: 'ImageUuid',
        name: 'uuid',
        description: 'Идентификатор изображения',
        in: 'query',
        required: true,
        schema: new OA\Schema(type: 'string')
    )]
    #[OA\Parameter(
        parameter: 'ProductUuid',
        name: 'productId',
        description: 'Идентификатор товара',
        in: 'query',
        required: true,
        schema: new OA\Schema(type: 'string')
    )]
    #[OA\Parameter(
        parameter: 'TypeId',
        name: 'typeId',
        description: 'Тип изображений',
        in: 'query',
        required: true,
        schema: new OA\Schema(type: 'int')
    )]

    public int $maxSizeKb = 5120;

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
