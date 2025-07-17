<?php

namespace App\Http\v1\Resources\Images;

use App\Http\v1\Resources\BaseResource;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * Вывод данных об изображении
 *
 * @property string $chainUuid
 * @property string $productId
 * @property int $typeId
 */
#[OA\Schema(
    title: 'Images DTO Resource',
    description: 'Данные о dto изображения для ответа',
    xml: new OA\Xml(name: 'ImagesDtoResource')
)]
class ImagesDtoResource extends BaseResource
{
    /**
     * Преобразует ресурс в массив
     *
     * @param Request $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $imageData = $this->resource;

        return [
            'chainUuid' => $imageData->chainUuid,
            'productId' => $imageData->productId,
            'typeId' => $imageData->typeId,
            'images' => $imageData->images,
        ];
    }
}
