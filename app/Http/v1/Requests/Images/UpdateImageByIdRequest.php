<?php

namespace App\Http\v1\Requests\Images;

use OpenApi\Attributes as OA;

/**
 * Запрос на обновление конкретного изображения
 *
 * @property array $images
 */
#[OA\Schema(
    title: 'UpdateByImageIdImagesRequest',
    xml: new OA\Xml(name: 'Update image by id')
)]
class UpdateImageByIdRequest extends UpdateImageRequest {}
