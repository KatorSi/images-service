<?php

namespace App\Http\v1\Resources\Images;

use App\Http\v1\Resources\BaseResource;
use Illuminate\Http\Request;

/**
 * Ресурс для возврата информации о задании обработки изображений
 */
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
