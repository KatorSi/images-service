<?php

namespace App\Http\v1\Enums;

enum ImageSize: string
{
    case THUMBNAIL = '150x150';
    case SMALL = '300x300';
    case MEDIUM = '600x600';
    case LARGE = '800x600';
    case XLARGE = '1200x900';
    case OPENGRAPH = '1200x630';

    /**
     * Возвращает массив числовых размеров
     *
     * @return array<int, int>
     */
    public function getDimensions(): array
    {
        [$width, $height] = explode('x', $this->value);

        return [(int) $width, (int) $height];
    }

    /**
     * Возвращает необходимые размеры изображения в зависимости от типа
     *
     * @param ImageType $type
     * @return array
     */
    public static function getDimensionsByType(ImageType $type): array
    {
        return match ($type) {
            ImageType::TYPE_ORIGINAL => [],
            ImageType::TYPE_MAIN, ImageType::TYPE_ADDITIONAL, ImageType::TYPE_OPENGRAPH => self::getAllDimensions(),
        };
    }

    /**
     * Возвращает массив всех размеров
     *
     * @return array<string, array<int, int>>
     */
    public static function getAllDimensions(): array
    {
        $dimensions = [];
        foreach (self::cases() as $case) {
            [$width, $height] = $case->getDimensions();
            $dimensions[$case->name] = [$width, $height];
        }
        return $dimensions;
    }
}
