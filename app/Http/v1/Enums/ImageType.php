<?php

namespace App\Http\v1\Enums;

enum ImageType: string
{
    case ORIGINAL = 'original';
    case MAIN = 'main';
    case ADDITIONAL = 'additional';
    case OPENGRAPH = 'opengraph';

    /**
     * Возвращает код типа изображения
     *
     * @return string
     */
    public function getTypeCode(): string
    {
        return match ($this) {
            self::ORIGINAL => 1,
            self::MAIN => 2,
            self::ADDITIONAL => 3,
            self::OPENGRAPH => 4,
        };
    }
}
