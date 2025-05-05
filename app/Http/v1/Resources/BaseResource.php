<?php

namespace App\Http\v1\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    title: 'Base Resource',
    description: 'Базовый ресурс для всех ресурсов',
    xml: new OA\Xml(name: 'BaseResource')
)]
class BaseResource extends JsonResource
{

}
