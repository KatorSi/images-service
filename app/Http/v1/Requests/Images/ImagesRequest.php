<?php

namespace App\Http\v1\Requests\Images;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use OpenApi\Attributes as OA;

/**
 * Базовый запрос к методам изображений
 *
 */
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
