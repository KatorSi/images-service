<?php

namespace App\Http\v1\Resources\Products;

use App\Http\v1\Resources\OneResource;
use App\Models\Products;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * Вывод данных о товаре
 *
 * @property string $id
 * @property string $name
 * @property string $categoryId
 * @property string $activeIngredient
 * @property string $dosage
 * @property string $manufacturer
 * @property string $country
 * @property string $primaryPacking
 * @property string $releaseForm
 * @property bool $isPrescription
 * @property int $createdAt
 * @property int $updatedAt
 * @property int $deletedAt
 */
#[OA\Schema(
    title: 'Product Resource',
    description: 'Данные товара для ответа',
    xml: new OA\Xml(name: 'ProductResource')
)]
class ProductsResource extends OneResource
{
    #[OA\Property(
        property: 'uuid',
        description: 'Идентификатор',
        type: 'uuid',
        example: '01970c53-96e3-72a4-b12f-6e258439321f',
    )]
    #[OA\Property(
        property: 'name',
        description: 'Название товара',
        type: 'string',
        example: 'Транидаб, 150 мг, капсулы, 60 шт.'
    )]
    #[OA\Property(
        property: 'categoryId',
        description: 'Идентификатор категории',
        type: 'uuid',
        example: '01970c53-96e3-72a4-b12f-6e258439321f',
    )]
    #[OA\Property(
        property: 'activeIngredient',
        description: 'uuid активного ингредиента',
        type: 'uuid',
        example: '550e8400-e29b-41d4-a716-446655440000',
    )]
    #[OA\Property(
        property: 'dosage',
        description: 'Дозировка',
        type: 'string',
        example: '70 мг',
    )]
    #[OA\Property(
        property: 'manufacturer',
        description: 'uuid производителя',
        type: 'uuid',
        example: '550e8400-e29b-41d4-a716-446655440000',
    )]
    #[OA\Property(
        property: 'country',
        description: 'uuid страны',
        type: 'uuid',
        example: '550e8400-e29b-41d4-a716-446655440000',
    )]
    #[OA\Property(
        property: 'primaryPacking',
        description: 'uud формата упаковки',
        type: 'uuid',
        example: '550e8400-e29b-41d4-a716-446655440000',
    )]
    #[OA\Property(
        property: 'releaseForm',
        description: 'uuid формата товара',
        type: 'uuid',
        example: '550e8400-e29b-41d4-a716-446655440000',
    )]
    #[OA\Property(
        property: 'isPrescription',
        description: 'Признак выпуска по рецепту',
        type: 'bool',
        example: false,
    )]
    #[OA\Property(
        property: 'createdAt',
        description: 'Дата создания',
        type: 'integer',
        example: 1747829746,
    )]
    #[OA\Property(
        property: 'updatedAt',
        description: 'Дата обновления',
        type: 'integer',
        example: 1747829746,
    )]
    #[OA\Property(
        property: 'deletedAt',
        description: 'Дата удаления',
        type: 'integer',
        example: null,
    )]
    /**
     * Преобразует ресурс в массив
     *
     * @param Request $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Products $productData */
        $productData = $this->resource;

        return [
            'uuid' => $productData['uuid'],
            'name' => $productData['name'],
            'categoryId' => $productData['categoryId'],
            'activeIngredient' => $productData['activeIngredient'],
            'dosage' => $productData['dosage'],
            'manufacturer' => $productData['manufacturer'],
            'country' => $productData['country'],
            'primaryPacking' => $productData['primaryPacking'],
            'releaseForm' => $productData['releaseForm'],
            'isPrescription' => $productData['isPrescription'],
            'createdAt' => $productData['createdAt'],
            'updatedAt' => $productData['updatedAt'],
            'deletedAt' => $productData['deletedAt'],
        ];
    }
}
