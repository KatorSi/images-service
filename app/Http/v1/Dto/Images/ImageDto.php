<?php

namespace App\Http\v1\Dto\Images;

use Intervention\Image\Interfaces\ImageInterface;

/**
 * DTO для изображений
 *
 * @property string $name
 * @property string $path
 * @property int $typeId
 * @property string $productId
 * @property string $ext
 * @property int $size
 * @property array<int, int> $dimension
 */
final class ImageDto
{
    public string $name;

    public string $path;

    public int $typeId;

    public string $productId;

    public string $ext;

    public int $size;

    public array $dimension;
    public array $resized;
    public array $optimized;
    public array $converted;

    /**
     * Конструктор класса DTO
     *
     * @param string $name
     * @param string $path
     * @param int $typeId
     * @param string $productId
     * @param string $ext
     * @param int $size
     * @param array<int, int> $dimension
     * @param array<int, ImageInterface|ImageDto> $resized
     * @param array<int, ImageInterface|ImageDto> $optimized
     * @param array<int, ImageInterface|ImageDto> $converted
     */
    public function __construct(
        string $name,
        string $path,
        int $typeId,
        string $productId,
        string $ext,
        int $size,
        array $dimension,
        array $resized = [],
        array $optimized = [],
        array $converted = []
    ) {
        $this->name = $name;
        $this->path = $path;
        $this->typeId = $typeId;
        $this->productId = $productId;
        $this->ext = $ext;
        $this->size = $size;
        $this->dimension = $dimension;
        $this->resized = $resized;
        $this->optimized = $optimized;
        $this->converted = $converted;
    }

    /**
     * Возвращает объект dto в виде массива
     *
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'path' => $this->path,
            'typeId' => $this->typeId,
            'productId' => $this->productId,
            'ext' => $this->ext,
            'size' => $this->size,
            'dimension' => $this->dimension,
        ];
    }
}
