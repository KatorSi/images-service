<?php

namespace App\Http\v1\Requests\Products;

use Illuminate\Foundation\Http\FormRequest;
use OpenApi\Attributes as OA;

#[OA\Schema(
    title: 'ProductRequest',
    xml: new OA\Xml(name: 'Product request')
)]
class ProductsRequest extends FormRequest
{

    #[OA\Property(
        property: 'name',
        description: 'Название товара',
        type: 'string',
        example: 'Транидаб, 150 мг, капсулы, 60 шт.'
    )]
    #[OA\Property(
        property: 'categoryId',
        description: 'Идентификатор категории',
        type: 'string',
        example: '550e8400-e29b-41d4-a716-446655440000',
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

    /**
     * Определяет, авторизован ли пользователь для выполнения этого запроса.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    public $stopOnFirstFailure = false;
}
