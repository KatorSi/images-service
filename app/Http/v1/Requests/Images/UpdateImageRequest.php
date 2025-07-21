<?php

namespace App\Http\v1\Requests\Images;

use App\Http\v1\Enums\ImageMimes;
use App\Http\v1\Rules\MixedImage;
use OpenApi\Attributes as OA;

/**
 * Базовый запрос на обновление изображения/й
 *
 * @property array $images
 */
#[OA\Schema(
    title: 'UpdateRequest',
    xml: new OA\Xml(name: 'Update image')
)]
class UpdateImageRequest extends ImagesRequest
{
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
     * Список правил валидации для запроса.
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'images' => 'required|array|min:1',
            'images.*' => [
                'required',
                new MixedImage(
                    ImageMimes::getAllMimes(),
                    config('MAX_IMAGE_SIZE', $this->maxSizeKb),
                ),
            ],
        ];
    }
}
