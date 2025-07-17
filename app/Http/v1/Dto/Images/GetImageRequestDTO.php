<?php

namespace App\Http\v1\Dto\Images;

class GetImageRequestDTO
{
    public ?string $uuid;

    public ?int $typeId;

    public ?string $productId;

    /**
     * Конструктор класса DTO
     *
     * @param string|null $uuid
     * @param string|null $productId
     * @param int|null $typeId
     */
    public function __construct(
        ?string $uuid,
        ?string $productId,
        ?int $typeId,
    ) {
        $this->uuid = $uuid;
        $this->typeId = $typeId;
        $this->productId = $productId;
    }

    /**
     * Возвращает данные запроса в виде массива
     *
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'productId' => $this->productId,
            'typeId' => $this->typeId,
        ];
    }
}
