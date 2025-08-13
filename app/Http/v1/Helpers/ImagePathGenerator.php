<?php

namespace App\Http\v1\Helpers;

use App\Models\Images;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ImagePathGenerator
{
    /**
     * Генерация путей для изображений
     *
     * @param string $uuid
     * @param int $type
     * @param array $dimensions
     * @param string $ext
     * @return string
     */
    public function generatePath(
        string $uuid,
        int $type,
        array $dimensions,
        string $ext,
    ): string {
        $date = date('Ymd');
        $name = Str::uuid()->toString();
        $width = $dimensions[0] ?? 0;
        $height = $dimensions[1] ?? 0;

        $filename = "{$name}.{$ext}";

        return "/{$uuid}/{$type}/{$date}/{$width}x{$height}/{$filename}";
    }

    /**
     * Возвращает шаблон пути изображений
     *
     * @param string $productUuid
     * @param int $typeId
     * @param string $imageName
     * @return string
     */
    public function getPattern(string $productUuid, int $typeId, string $imageName): string
    {
        return "{$productUuid}/{$typeId}/*/*/{$imageName}";
    }

    /**
     * Изменение формата файла в пути
     *
     * @param string $originalPath
     * @param string $extension
     * @return string
     */
    public function changeExtensionPath(string $originalPath, string $extension): string
    {
        $originalExtension = pathinfo($originalPath, PATHINFO_EXTENSION);

        return str_replace($originalExtension, $extension, $originalPath);
    }

    /**
     * Изменение размера в пути к файлу
     *
     * @param string $originalPath
     * @param array $oldDim
     * @param array $newDim
     * @return string
     */
    public function changeDimensionPath(string $originalPath, array $oldDim, array $newDim): string
    {
        $oldDim = implode('x', $oldDim);
        $newDim = implode('x', $newDim);

        return str_replace($oldDim, $newDim, $originalPath);
    }
}
