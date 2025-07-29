<?php

namespace App\Http\v1\Requests\Images;

use App\Http\v1\Exceptions\BadRequestException;
use Illuminate\Validation\Validator;
use OpenApi\Attributes as OA;

/**
 * Запрос на создание(загрузку) нового изображения
 *
 */
#[OA\Schema(
    title: 'CreateImagesRequest',
    required: [
        'productId',
        'typeId',
        'images',
    ],
    xml: new OA\Xml(name: 'CreateImagesRequest')
)]
class CreateImagesRequest extends ImagesRequest
{
    #[OA\Property(
        property: 'productId',
        description: 'Идентификатор товара',
        type: 'uuid',
        example: '0197c49b-4a17-73bd-93a7-ed8dfddbee01'
    )]
    #[OA\Property(
        property: 'typeId',
        description: 'Тип изображений',
        type: 'int',
        example: 3
    )]
    #[OA\Property(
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
    )]
    /**
     * Дополнительная валидация после обработки основных правил
     *
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (!empty($validator->errors()->isNotEmpty())) {
                    throw new BadRequestException($validator->errors()->first());
                }
            },
        ];
    }

    /**
     * Список правил валидации для запроса
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['productId'][] = 'required';
        $rules['typeId'][] = 'required';
        $rules['images'][] = 'required';
        $rules['images.*'][] = 'required';

        return $rules;
    }
}
