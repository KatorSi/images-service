<?php

namespace App\Http\v1\Dto\Images;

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
final class ImageResponseDTO
{
    public string $uuid;
    public string $productId;
    public int $typeId;
    public array $images;
    public array $errors;

    /**
     * Конструктор класса DTO
     *
     * @param string $uuid
     * @param string $productId
     * @param int $typeId
     * @param array $images
     */
    public function __construct(string $uuid, string $productId, int $typeId, array $images)
    {
        $this->uuid = $uuid;
        $this->productId = $productId;
        $this->typeId = $typeId;
        $this->images = $images;
    }

    /**
     * Возвращает объект dto в виде массива
     *
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'productId' => $this->productId,
            'typeId' => $this->typeId,
            'images' => $this->images,
        ];
    }

    /**
     * Добавляет ошибку в массив
     *
     * @param array<string, int|string> $error
     * @return void
     */
    public function addError(array $error): void
    {
        $this->errors[] = $error;
    }
}
