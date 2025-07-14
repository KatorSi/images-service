<?php

namespace App\Http\v1\Enums;

enum ImageMimes: string
{
    case JPEG = 'jpeg';
    case PNG = 'png';
    case WEBP = 'webp';
    case JPG = 'jpg';

    /**
     * Возвращает список поддерживаемых форматов изображений
     *
     * @return array<int, string>
     */
    public static function getAllMimes(): array
    {
        $mimes = [];
        foreach (self::cases() as $case) {
            $mimes[] = $case->value;
        }
        return $mimes;
    }
}
