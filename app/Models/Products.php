<?php

namespace App\Models;

use Database\Factories\ProductsFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OpenApi\Attributes as OA;

/**
 * Модель товара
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
 * @property int $createdAt
 * @property int $updatedAt
 * @property int $deletedAt
 */
#[OA\Schema(
    title: 'Products Model',
    xml: new OA\Xml(name: 'Products')
)]
class Products extends BaseModel
{
    /** @use HasFactory<ProductsFactory> */
    use HasFactory;

    #[OA\Property(
        property: 'uuid',
        description: 'Идентификатор товара',
        type: 'uuid',
        example: '01970c53-96e3-72a4-b12f-6e258439321f'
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
    #[OA\Property(
        property: 'createdAt',
        description: 'Дата создания товара',
        type: 'integer',
        example: 1747829746,
    )]
    #[OA\Property(
        property: 'updatedAt',
        description: 'Дата обновления товара',
        type: 'integer',
        example: 1747829746,
    )]
    #[OA\Property(
        property: 'deletedAt',
        description: 'Дата удаления товара',
        type: 'integer',
        example: null,
    )]

    /**
     * Таблица в БД
     */
    protected $table = 'products';

    /** @var array<int, string>|bool */
    protected $guarded = ['uuid'];

    /** Первичный ключ */
    protected $primaryKey = 'uuid';

    /** @var array<int, string> */
    protected $fillable = [
        'name',
        'categoryId',
        'activeIngredient',
        'dosage',
        'manufacturer',
        'country',
        'primaryPacking',
        'releaseForm',
        'isPrescription',
    ];

    /**
     * Массив полей с приведением типов
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'timestamp',
        'updated_at' => 'timestamp',
        'deleted_at' => 'timestamp',
    ];

    /**
     * Получение всех связанных изображений
     *
     * @return HasMany
     */
    public function images(): HasMany
    {
        return $this->hasMany(Images::class, 'product_id');
    }
}
