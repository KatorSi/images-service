<?php

namespace App\Http\v1\Dto\Images;

use Illuminate\Http\UploadedFile;

class ImageRequestDTO
{
    /** @var string */
    public string $name;

    /** @var int */
    public int $typeId;

    /** @var string */
    public string $productId;

    /** @var array<UploadedFile, string> */
    public array $images;

    /** @var string|null */
    public ?string $imageId;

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
        string $name,
        string $productId,
        int $typeId,
        array $images,
        ?string $imageId = null
    ) {
        $this->name = $name;
        $this->typeId = $typeId;
        $this->productId = $productId;
        $this->images = $images;
        $this->imageId = $imageId;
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
            'imageId' => $this->imageId,
        ];
    }
}
