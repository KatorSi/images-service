<?php

namespace App\Http\v1\Dto\Images;

use JsonSerializable;

/**
 * DTO для изображений
 *
 * @property string $name
 * @property int $typeId
 * @property string $productId
 * @property array<int, mixed> $images
 */
final class ImageRequestDTO implements JsonSerializable
{
    public string $name;
    public int $typeId;
    public string $productId;
    public array $operations;
    public array $images;

    /**
     * Конструктор класса DTO
     *
     * @param string $name
     * @param int $typeId
     * @param string $productId
     * @param array<int, mixed> $images
     * @param array $operations
     */
    public function __construct(
        string $name,
        int $typeId,
        string $productId,
        array $images,
        array $operations
    ) {
        $this->name = $name;
        $this->typeId = $typeId;
        $this->productId = $productId;
        $this->images = $images;
        $this->operations = $operations;
    }

    /**
     * Возвращает объект dto в виде массива
     *
     * @return array<string, int|string|array<int, array<string, string>>>
     */
    public function jsonSerialize(): array
    {
        return [
            'name' => $this->name,
            'type_id' => $this->typeId,
            'product_id' => $this->productId,
            'images' => $this->images,
        ];
    }

    /**
     * Синоним для jsonSerialize
     *
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return $this->jsonSerialize();
    }
}
