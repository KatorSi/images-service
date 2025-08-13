<?php

namespace App\Http\v1\Resources\Chains;

use App\Http\v1\Resources\BaseResource;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * Вывод данных о цепочке
 *
 * @property string $uuid
 * @property string $currentStep
 * @property string $status
 * @property string $error
 * @property int $createdAt
 * @property int $updatedAt
 */
#[OA\Schema(
    schema: 'ChainsDtoResource',
    title: 'Chains DTO Resource',
    description: 'Данные о dto цепочки для ответа',
    properties: [
        new OA\Property(
            property: 'body',
            properties: [
                new OA\Property(
                    property: 'uuid',
                    type: 'string',
                    example: '01973507-58g1-7898-b3da-e6jif7fab4ce'
                ),
                new OA\Property(
                    property: 'currentStep',
                    type: 'string',
                    example: 'resize'
                ),
                new OA\Property(
                    property: 'status',
                    type: 'string',
                    example: 'processing',
                ),
                new OA\Property(
                    property: 'error',
                    type: 'string',
                    example: null,
                ),
                new OA\Property(
                    property: 'createdAt',
                    type: 'int',
                    example: 1754919893,
                ),
                new OA\Property(
                    property: 'updatedAt',
                    type: 'int',
                    example: 1754919909,
                ),
            ],
            type: 'object'
        ),
    ],
    xml: new OA\Xml(name: 'ChainsDtoResource')
)]
class ChainsDtoResource extends BaseResource {}
