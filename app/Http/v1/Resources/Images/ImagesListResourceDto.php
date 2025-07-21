<?php

namespace App\Http\v1\Resources\Images;

use App\Http\v1\Dto\Images\GetImageResponseDTO;
use App\Http\v1\Resources\BaseResource;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ImagesListResourceDto',
    title: 'Images List Resource Dto',
    description: 'Список dto-изображений для ответа',
    xml: new OA\Xml(name: 'ImagesListResourceDto')
)]
class ImagesListResourceDto extends BaseResource
{
    #[OA\Property(
        property: 'list',
        description: 'Список изображений',
        type: 'array',
        items: new OA\Items(
            type: 'array',
            items: new OA\Items(
                ref: GetImageResponseDTO::class
            ),
        ),
    )]
    public array $list;

    /**
     * Преобразует ресурс в массив
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        return ['list' => $this->resource];
    }
}
