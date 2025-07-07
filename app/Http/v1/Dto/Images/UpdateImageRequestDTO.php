<?php

namespace App\Http\v1\Dto\Images;

use Illuminate\Http\UploadedFile;

/**
 * DTO для изображений
 *
 * @property string $name
 * @property int $typeId
 * @property string $productId
 * @property string|null $uuid
 * @property array<int, UploadedFile|string> $images
 */
final class UpdateImageRequestDTO extends ImageRequestDTO
{
    public string $name;

    public int $typeId;
    public string $method;

    public string $productId;

    public ?string $uuid;

    public array $images;

    /**
     * Конструктор класса DTO
     *
     * @param string $name
     * @param string $productId
     * @param int $typeId
     * @param string|null $uuid
     * @param array<int, UploadedFile|string> $images
     */
    public function __construct(
        string $name,
        string $productId,
        int $typeId,
        array $images,
        ?string $uuid = null
    ) {
        $this->name = $name;
        $this->typeId = $typeId;
        $this->productId = $productId;
        $this->images = $images;
        $this->uuid = $uuid;
    }

    /**
     * Возвращает данные запроса в виде массива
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
            'uuid' => $this->uuid,
        ];
    }
}
