<?php

namespace App\Http\v1\Dto\Images;

use JsonSerializable;

/**
 * DTO для изображений
 *
 * @property array<int, ImageDto> $images
 * @property string $uuid
 * @property string $name
 * @property string $path
 * @property int $typeId
 * @property string $productId
 * @property string $mimeType
 * @property int $size
 * @property array<int, int> $dimensions
 */
final class ImageResponseDTO implements JsonSerializable
{
    /**
     * Конструктор класса DTO
     *
     * @param array $images
     * @param string $uuid
     */
    public function __construct(
        string $uuid,
        array $images,
        /*string $name,
        string $path,
        int $typeId,
        string $productId,
        string $mimeType,
        int $size,*/
    ) {}

    /**
     * Возвращает объект dto в виде массива
     *
     * @return array<string, int|string>
     */
    public function jsonSerialize(): array
    {
        return [
            'uuid' => $this->uuid,
            'images' => $this->images,
            /*'name' => $this->name,
            'path' => $this->path,
            'type_id' => $this->typeId,
            'product_id' => $this->productId,
            'mime_type' => $this->mimeType,
            'size' => $this->size,*/
        ];
    }
}
