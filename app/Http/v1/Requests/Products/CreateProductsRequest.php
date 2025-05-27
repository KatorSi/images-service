<?php

namespace App\Http\v1\Requests\Products;

use Illuminate\Validation\Validator;
use OpenApi\Attributes as OA;

/**
 * Запрос на создание нового товара
 *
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
    title: 'CreateProductsRequest',
    required: [
        'name',
        'categoryId',
        'activeIngredient',
        'dosage',
        'manufacturer',
        'country',
        'primaryPacking',
        'releaseForm'
    ],
    xml: new OA\Xml(name: 'Create products request')
)]
class CreateProductsRequest extends ProductsRequest
{

    /**
     * Список правил валидации для запроса.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'categoryId' => 'required|integer',
            'activeIngredient' => 'required|uuid',
            'dosage' => 'required|string|max:100',
            'manufacturer' => 'required|uuid',
            'country' => 'required|uuid',
            'primaryPacking' => 'required|uuid',
            'releaseForm' => 'required|uuid',
            'isPrescription' => 'boolean'
        ];
    }
}
