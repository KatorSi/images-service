<?php

namespace App\Http\v1\Requests\Images;

use OpenApi\Attributes as OA;

/**
 * Запрос на обновление конкретного изображения
 *
 * @property array $images
 */
#[OA\Schema(
    schema: 'UpdateImageByIdRequest',
    title: 'UpdateImageByIdRequest',
    description: 'Обновление изображения по uuid',
    xml: new OA\Xml(name: 'UpdateImageByIdRequest')
)]
class UpdateImageByIdRequest extends UpdateImageRequest {}
