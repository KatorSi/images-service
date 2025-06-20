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
    protected string $name;

    protected string $path;

    protected int $typeId;

    protected int $productId;

    protected string $ext;

    protected int $size;

    protected array $dimension;
    public array $resized;
    public array $optimized;
    public array $converted;

    /**
     * Конструктор класса DTO
     *
     * @param string $name
     * @param string $path
     * @param int $typeId
     * @param int $productId
     * @param string $ext
     * @param int $size
     * @param array<int, int> $dimension
     * @param array<int, ImageInterface> $resized
     * @param array<int, ImageInterface> $optimized
     * @param array<int, ImageInterface> $converted
     */
    public function __construct(
        string $name,
        string $path,
        int $typeId,
        int $productId,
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
