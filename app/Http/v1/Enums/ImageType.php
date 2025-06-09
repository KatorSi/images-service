<?php

namespace App\Http\v1\Enums;

enum ImageType: string
{
    case TYPE_ORIGINAL = 'original';
    case TYPE_MAIN = 'main';
    case TYPE_ADDITIONAL = 'additional';
    case TYPE_OPENGRAPH = 'opengraph';

    /**
     * Возвращает тип по коду
     *
     * @param int $code
     * @return self
     */
    public static function getTypeByCode(int $code): self
    {
        return match ($code) {
            1 => self::TYPE_ORIGINAL,
            2 => self::TYPE_MAIN,
            3 => self::TYPE_ADDITIONAL,
            4 => self::TYPE_OPENGRAPH,
        };
    }

    /**
     * Возвращает код типа
     *
     * @return int
     */
    public function code(): int
    {
        return match ($this) {
            self::TYPE_ORIGINAL => 1,
            self::TYPE_MAIN => 2,
            self::TYPE_ADDITIONAL => 3,
            self::TYPE_OPENGRAPH => 4,
        };
    }
}
