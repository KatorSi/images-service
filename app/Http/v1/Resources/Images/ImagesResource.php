<?php

namespace App\Http\v1\Resources\Images;

use App\Http\v1\Resources\OneResource;
use App\Models\Images;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * Вывод данных об изображении
 *
 * @property string $uuid
 * @property string $name
 * @property string $productId
 * @property string $path
 * @property int $createdAt
 * @property int $updatedAt
 * @property int $deletedAt
 */
#[OA\Schema(
    title: 'Images Resource',
    description: 'Данные об изображении для ответа',
    xml: new OA\Xml(name: 'ImagesResource')
)]
class ImagesResource extends OneResource
{
    /**
     * Преобразует ресурс в массив
     *
     * @param Request $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Images $imageData */
        $imageData = $this->resource;

        return [
            'uuid' => $imageData->uuid,
            'name' => $imageData->name,
            'productId' => $imageData->productId,
            'path' => $imageData->path,
            'urls' => $imageData->urls,
            'createdAt' => $imageData->createdAt,
            'updatedAt' => $imageData->updatedAt,
        ];
    }
}
