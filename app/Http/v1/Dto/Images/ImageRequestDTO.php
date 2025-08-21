<?php

namespace App\Http\v1\Dto\Images;

use Illuminate\Http\UploadedFile;

class ImageRequestDTO
{
    /**
     * Конструктор класса DTO
     *
     * @param string $name
     * @param string $productId
     * @param int $typeId
     * @param array<int, UploadedFile|string> $images
     * @param string|null $imageId
     */
    public function __construct(
        public readonly string $name,
        public readonly string $productId,
        public readonly int $typeId,
        public readonly array $images,
        public readonly ?string $imageId = null
    ) {}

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
            'imageId' => $this->imageId,
        ];
    }
}
