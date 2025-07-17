<?php

namespace App\Http\v1\Dto\Images;

use App\Models\Images;

/**
 * DTO для выдачи информации об изображении
 *
 * @property Images $image
 * @property array $urls
 */
final class GetImageResponseDTO
{
    /** @var Images */
    public Images $image;

    /** @var array */
    public array $urls;

    /**
     * Конструктор класса DTO
     *
     * @param Images $image
     * @param array $urls
     */
    public function __construct(Images $image, array $urls)
    {
        $this->image = $image;
        $this->urls = $urls;
    }

    /**
     * Возвращает объект dto в виде массива
     *
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return array_merge($this->image->toArray(), ['urls' => $this->urls]);
    }
}
