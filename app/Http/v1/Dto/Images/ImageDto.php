<?php

namespace App\Http\v1\Dto\Images;

use Intervention\Image\Interfaces\ImageInterface;

/**
 * DTO для обработки изображений
 *
 * @property string $name
 * @property string $path
 * @property int $typeId
 * @property string $productId
 * @property string $extension
 * @property int $size
 * @property array<int, int> $dimension
 */
final class ImageDto
{
    /** @var string */
    public string $name;

    /** @var string */
    public string $path;

    /** @var int */
    public int $typeId;

    /** @var string */
    public string $productId;

    /** @var string */
    public string $extension;

    /** @var int */
    public int $size;

    /** @var array<int, int> width, height */
    public array $dimension;

    /** @var array<int, ImageDto|ImageInterface> */
    public array $resized;

    /** @var array<int, ImageDto|ImageInterface> */
    public array $optimized;

    /** @var array<int, ImageDto|ImageInterface> */
    public array $converted;

    /**
     * Конструктор класса DTO
     *
     * @param string $name
     * @param string $path
     * @param int $typeId
     * @param string $productId
     * @param string $extension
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
        string $extension,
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
        $this->extension = $extension;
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
            'extension' => $this->extension,
            'size' => $this->size,
            'dimension' => implode('x', $this->dimension),
        ];
    }
}
