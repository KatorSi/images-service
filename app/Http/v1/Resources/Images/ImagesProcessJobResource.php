<?php

namespace App\Http\v1\Resources\Images;

use App\Http\v1\Requests\Images\CreateImagesRequest;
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
        /** @var CreateImagesRequest $request */
        return [
            'name' => $request->name,
            'productId' => $request->productId,
            'typeId' => $request->typeId,
        ];
    }
}
