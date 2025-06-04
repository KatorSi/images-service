<?php

namespace App\Http\v1\Dto\Images;

use JsonSerializable;

/**
 * DTO для изображений
 *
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
     * @param string $uuid
     * @param string $name
     * @param string $path
     * @param int $typeId
     * @param string $productId
     * @param string $mimeType
     * @param int $size
     */
    public function __construct(
        string $uuid,
        string $name,
        string $path,
        int $typeId,
        string $productId,
        string $mimeType,
        int $size,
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
            'name' => $this->name,
            'path' => $this->path,
            'type_id' => $this->typeId,
            'product_id' => $this->productId,
            'mime_type' => $this->mimeType,
            'size' => $this->size,
        ];
    }

    /**
     * Создание объекта dto из данных массива
     *
     * @param array<string, int|string> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            uuid: $data['uuid'],
            name: $data['name'],
            path: $data['path'],
            typeId: $data['type_id'],
            productId: $data['product_id'],
            mimeType: $data['mime_type'],
            size: $data['size']
        );
    }
}
