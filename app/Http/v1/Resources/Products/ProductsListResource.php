<?php

namespace App\Http\v1\Resources\Products;

use App\Http\v1\Resources\ListResource;
use App\Models\Products;
use OpenApi\Attributes as OA;

#[OA\Schema(
    title: 'Products List Resource',
    description: 'Список товаров',
    xml: new OA\Xml(name: 'ProductsListResource')
)]
class ProductsListResource extends ListResource
{

    #[OA\Property(
        property: 'list',
        description: 'Список товаров',
        type: 'array',
        items: new OA\Items(
            type: 'array',
            items: new OA\Items(
                ref: Products::class
            ),
        ),
    )]
    public array $list;
}
