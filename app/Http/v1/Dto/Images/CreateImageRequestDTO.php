<?php

namespace App\Http\v1\Dto\Images;

use Illuminate\Http\UploadedFile;

/**
 * DTO для изображений
 *
 * @property string $name
 * @property int $typeId
 * @property string $productId
 * @property array<int, UploadedFile|string> $images
 */
final class CreateImageRequestDTO extends ImageRequestDTO
{
    public string $name; // можно найти в базе по productId убрать

    public int $typeId; // вся движуха идет или по typeId (тогда удаляются/заменяются все)
    public string $method; // метод запроса (POST, PUT, PATCH, DELETE)

    public string $productId;

    public array $images;

    /**
     * Конструктор класса DTO
     *
     * @param string $name
     * @param string $productId
     * @param int $typeId
     * @param array<int, UploadedFile|string> $images
     */
    public function __construct(
        string $name,
        string $productId,
        int $typeId,
        array $images,
    ) {
        $this->name = $name;
        $this->typeId = $typeId;
        $this->productId = $productId;
        $this->images = $images;
    }

    /**
     * Синоним для jsonSerialize
     *
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'productId' => $this->productId,
            'typeId' => $this->typeId,
            'images' => $this->images,
        ];
    }
}
