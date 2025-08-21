<?php

namespace App\Http\v1\Enums;

enum ImageType: int
{
    case TYPE_MAIN = 1;
    case TYPE_ADDITIONAL = 2;
    case TYPE_OPENGRAPH = 3;

    /**
     * Возвращает возможные значения типов
     *
     * @return array<int, int>
     */
    public function getValues(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Возвращает доступные для загрузки типы изображений
     *
     * @return array<int, int>
     */
    public static function getDownloadableValues(): array
    {
        return [
            self::TYPE_MAIN->value,
            self::TYPE_ADDITIONAL->value,
            self::TYPE_OPENGRAPH->value,
        ];
    }

    /**
     * Проверяет валидность типа изображения
     *
     * @param int $typeId
     * @return bool
     */
    public static function checkValidType(int $typeId): bool
    {
        if (!in_array($typeId, self::getDownloadableValues())) {
            return false;
        }
        return true;
    }
}
