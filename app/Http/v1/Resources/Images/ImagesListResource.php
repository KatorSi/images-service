<?php

namespace App\Http\v1\Resources\Images;

use App\Http\v1\Resources\ListResource;
use App\Models\Images;
use OpenApi\Attributes as OA;

#[OA\Schema(
    title: 'Images List Resource',
    description: 'Список изображений для ответа',
    xml: new OA\Xml(name: 'ImagesListResource')
)]
class ImagesListResource extends ListResource
{
    #[OA\Property(
        property: 'list',
        description: 'Список изображений',
        type: 'array',
        items: new OA\Items(
            type: 'array',
            items: new OA\Items(
                ref: Images::class
            ),
        ),
    )]
    public array $list;
}
