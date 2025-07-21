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
    xml: new OA\Xml(name: 'UpdateByImageTypeRequest')
)]
class UpdateImageByTypeRequest extends UpdateImageRequest {}
