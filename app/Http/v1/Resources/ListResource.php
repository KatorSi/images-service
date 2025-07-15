<?php

namespace App\Http\v1\Resources;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    title: 'List Resource',
    description: 'Список',
    xml: new OA\Xml(name: 'ListResource')
)]
class ListResource extends JsonResource
{
    #[OA\Property(
        property: 'count',
        description: 'Всего количество строк',
        type: 'integer',
        default: 1,
    )]
    public int $count;

    #[OA\Property(
        property: 'pages',
        description: 'Всего количество страниц',
        type: 'integer',
        default: 1,
    )]
    public int $pages;

    #[OA\Property(
        property: 'perPage',
        description: 'Количество строк на странице',
        type: 'integer',
        default: 500,
    )]
    public int $perPage;

    #[OA\Property(
        property: 'list',
        description: 'Список результатов',
        type: 'array',
        items: new OA\Items(
            type: 'array',
            items: new OA\Items(),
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
        $resource = $this->resource;

        return $this->fillFields($resource);
    }

    /**
     * Форматирует данные пагинатора
     *
     * @param LengthAwarePaginator $paginator
     * @return array
     */
    public function fillFields(LengthAwarePaginator $paginator): array
    {
        return [
            'count' => $paginator->total(),
            'pages' => $paginator->lastPage(),
            'page' => $paginator->currentPage(),
            'perPage' => $paginator->perPage(),
            'list' => $paginator->items(),
        ];
    }
}
