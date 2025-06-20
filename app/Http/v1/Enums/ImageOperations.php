<?php

namespace App\Http\v1\Enums;

enum ImageOperations: string
{
    case DELETE = 'delete';
    case RESIZE = 'resize';
    case OPTIMIZE = 'optimize';
    case WEBP = 'webp';
    case PNG = 'png';
    case SAVE_CREATE = 'save_create';
    case SAVE_UPDATE = 'save_update';

    /**
     * Операции, выполняемые по умолчанию
     *
     * @return array<int, ImageOperations>
     */
    public static function getDefaultOperations(): array
    {
        return [
            self::RESIZE,
            self::WEBP,
            self::PNG,
            self::OPTIMIZE,
        ];
    }
}
