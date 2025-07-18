<?php

namespace App\Http\v1\Resources\Images;

use App\Http\v1\Resources\BaseResource;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * Ресурс для возврата информации о задании обработки изображений
 */
#[OA\Schema(
    title: 'ImagesProcessJobResource',
    xml: new OA\Xml(name: 'ImagesProcessJobResource')
)]
class ImagesProcessJobResource extends BaseResource
{
    /**
     * Возвращает сообщение об успешном создании задачи
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        $resource = $this->resource;

        return [
            'chainUuid' => $resource->chainUuid,
            'productId' => $resource->productId,
            'typeId' => $resource->typeId,
        ];
    }
}
