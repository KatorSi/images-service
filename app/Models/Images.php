<?php

namespace App\Models;

use App\Http\v1\Services\ImageStorageService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;

/**
 * Модель изображений
 *
 * @property string $uuid
 * @property string $name
 * @property int $typeId
 * @property string $productId
 * @property string $extension
 * @property string $dimension
 * @property int $size
 * @property string $path
 * @property int $createdAt
 * @property int $updatedAt
 */
#[OA\Schema(
    title: 'Images Model',
    xml: new OA\Xml(name: 'Images')
)]
class Images extends BaseModel
{
    #[OA\Property(
        property: 'uuid',
        description: 'Идентификатор изображения',
        type: 'uuid',
        example: '01970c53-96e3-72a4-b12f-6e258439321f'
    )]
    #[OA\Property(
        property: 'name',
        description: 'Название',
        type: 'string',
        example: 'фото на память.jpg'
    )]
    #[OA\Property(
        property: 'productId',
        description: 'Идентификатор привязанного товара',
        type: 'string',
        example: '550e8400-e29b-41d4-a716-446655440000',
    )]
    #[OA\Property(
        property: 'path',
        description: 'Путь до изображения',
        type: 'string',
        example: 'path/to/image/folder',
    )]
    #[OA\Property(
        property: 'extension',
        description: 'Формат изображения',
        type: 'string',
        example: 'jpg',
    )]
    #[OA\Property(
        property: 'dimension',
        description: 'Разрешение изображения',
        type: 'string',
        example: '800x600',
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

    /** Таблица в БД */
    protected $table = 'images';

    /** Первичный ключ */
    protected $primaryKey = 'uuid';

    /** @var array<int, string> */
    public $guarded = [];

    /** @var array<string, string> */
    protected $casts = [
        'created_at' => 'timestamp',
        'updated_at' => 'timestamp',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Products::class, 'product_id');
    }

    /**
     * Возвращает разрешение изображения в виде массива
     *
     * @return array<int, int>
     */
    public function getArrayDimension(): array
    {
        return explode('x', $this->dimension);
    }

    /**
     * Возвращает изображение по идентификатору
     *
     * @param string $uuid
     * @return Images
     */
    public static function getById(string $uuid): Images
    {
        return Images::query()->findOrFail($uuid);
    }

    /**
     * Возвращает изображения продукта по типу
     *
     * @param string $productId
     * @param int $typeId
     * @return Collection
     */
    public static function getProductImagesByTypeId(string $productId, int $typeId): Collection
    {
        return Images::query()->where('productId', $productId)->where('typeId', $typeId)->get();
    }

    /**
     * Сохраняет изображение в БД
     *
     * @param array $data
     * @return Images
     */
    public static function saveImage(array $data): Images
    {
        try {
            $image = DB::transaction(static function () use ($data) {
                $image = new Images($data);
                $image->product()->associate($image->productId);
                $image->save();

                return $image;
            });
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            abort(400, 'Ошибка сохранения изображения');
        }

        return $image;
    }

    /**
     * Удаление изображения и связей
     *
     * @param Images $image
     * @return void
     */
    public static function deleteImage(Images $image): void
    {
        try {
            DB::transaction(static function () use ($image) {
                $image->product()->dissociate();
                $image->delete();
            });
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            abort(400, 'Ошибка удаления изображения из базы данных');
        }
    }
}
