<?php

namespace App\Http\v1\Dto\Images;

use Illuminate\Http\UploadedFile;

class ImageRequestDTO
{
    public string $name;

    public int $typeId;
    public string $method;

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
        ];
    }
}
