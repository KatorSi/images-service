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
        parent::__construct($name, $productId, $typeId, $images);
        $this->imageId = $imageId;
    }

    /**
     * Возвращает данные запроса в виде массива
     *
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return array_merge(parent::toArray(), ['imageId' => $this->imageId]);
    }
}
