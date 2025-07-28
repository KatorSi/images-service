<?php

namespace App\Http\v1\Requests\Products;

use OpenApi\Attributes as OA;

/**
 * Запрос на создание нового товара
 *
 * @property string $uuid
 * @property string $name
 * @property string $categoryId
 * @property string $activeIngredient
 * @property string $dosage
 * @property string $manufacturer
 * @property string $country
 * @property string $primaryPacking
 * @property string $releaseForm
 * @property bool $isPrescription
 */
#[OA\Schema(
    title: 'UpdateProductsRequest',
    xml: new OA\Xml(name: 'Update products request')
)]
class UpdateProductsRequest extends ProductsRequest
{
    /**
     * Список правил валидации для запроса.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'uuid' => 'uuid',
            'name' => 'string|max:100',
            'categoryId' => 'uuid',
            'activeIngredient' => 'uuid',
            'dosage' => 'string|max:100',
            'manufacturer' => 'uuid',
            'country' => 'uuid',
            'primaryPacking' => 'uuid',
            'releaseForm' => 'uuid',
            'isPrescription' => 'boolean',
        ];
    }
}
