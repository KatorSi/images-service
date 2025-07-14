<?php

namespace App\Http\v1\Requests\Images;

use App\Http\v1\Enums\ImageMimes;
use App\Http\v1\Rules\MixedImage;
use OpenApi\Attributes as OA;

/**
 * Запрос на обновление изображений
 *
 * @property array $images
 * @property int $typeId
 */
#[OA\Schema(
    title: 'UpdateByImageTypeRequest',
    xml: new OA\Xml(name: 'Update image by type')
)]
class UpdateImageByTypeRequest extends UpdateImageRequest
{
    /**
     * Список правил валидации для запроса
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'productId' => 'required|uuid|exists:products,uuid',
        ]);
    }
}
