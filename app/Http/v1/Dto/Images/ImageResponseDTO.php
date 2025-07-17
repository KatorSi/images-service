<?php

namespace App\Http\v1\Dto\Images;

/**
 * DTO для изображений
 *
 * @property string $chainUuid
 * @property int $typeId
 * @property string $productId
 * @property array<int, ImageDto> $images
 */
final class ImageResponseDTO
{
    /** @var string|null */
    public ?string $chainUuid;

    /** @var string */
    public string $productId;

    /** @var int */
    public int $typeId;

    /** @var array */
    public array $images;

    /** @var array */
    public array $errors;

    /**
     * Конструктор класса DTO
     *
     * @param string|null $chainUuid
     * @param string $productId
     * @param int $typeId
     * @param array $images
     */
    public function __construct(?string $chainUuid, string $productId, int $typeId, array $images)
    {
        $this->chainUuid = $chainUuid;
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
            'chainUuid' => $this->chainUuid,
            'productId' => $this->productId,
            'typeId' => $this->typeId,
            'images' => $this->images,
        ];
    }
}
