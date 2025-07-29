<?php

namespace App\Http\v1\Requests\Images;

use App\Http\v1\Enums\ImageMimes;
use App\Http\v1\Rules\MixedImage;
use Illuminate\Http\UploadedFile;
use OpenApi\Attributes as OA;

/**
 * Запрос на обновление изображений
 *
 * @property int $typeId
 * @property array<int, UploadedFile|string> $images
 */
#[OA\Schema(
    title: 'UpdateByImageTypeRequest',
    xml: new OA\Xml(name: 'UpdateByImageTypeRequest')
)]
class UpdateImageByTypeRequest extends UpdateImageRequest
{
    /**
     * Список правил валидации запроса
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['typeId'][] = 'required';

        return $rules;
    }
}
