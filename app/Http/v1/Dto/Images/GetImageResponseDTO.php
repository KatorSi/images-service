<?php

namespace App\Http\v1\Dto\Images;

use App\Models\Images;
use OpenApi\Attributes as OA;

/**
 * DTO для выдачи информации об изображении
 *
 * @property Images $image
 * @property array $urls
 */
#[OA\Schema(
    schema: 'GetImageResponseDTO',
    title: 'Get Image Response DTO',
    description: 'Данные о dto для выдачи информации об изображении',
    properties: [
        new OA\Property(
            property: 'image',
            ref: '#/components/schemas/Images',
        ),
        new OA\Property(
            property: 'urls',
            type: 'array',
            items: new OA\Items(
                type: 'string',
                example: 'http://localhost/public/storage/01973507-58d1-7338-b3da-e6bcf7fab4ce/3/20250717/205x148/tranidab_20.jpg'
            )
        ),
    ],
    xml: new OA\Xml(name: 'GetImageResponseDTO')
)]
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
     * @return array<string, int|string|array>
     */
    public function toArray(): array
    {
        return ['image' => $this->image->toArray(), 'urls' => $this->urls];
    }
}
