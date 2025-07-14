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
    /**
     * Конструктор класса DTO
     *
     * @param string $name
     * @param string $productId
     * @param int $typeId
     * @param array<int, UploadedFile|string> $images
     */
    /*public function __construct(
        string $name,
        string $productId,
        int $typeId,
        array $images,
    ) {
        $this->name = $name;
        $this->typeId = $typeId;
        $this->productId = $productId;
        $this->images = $images;
    }*/
}
