<?php

namespace App\Http\v1\Helpers;

use App\Http\v1\Enums\ImageType;
use App\Models\ProductsImages;

class ImagePathGenerator
{
    /**
     * Генерация путей для изображений
     *
     * @param string $uuid
     * @param ImageType $type
     * @param string $name
     * @param array $dimensions
     * @param string $ext
     * @return string
     */
    public function generatePath(
        string $uuid,
        ImageType $type,
        string $name,
        array $dimensions,
        string $ext
    ): string {
        $date = date('Ymd');
        $transName = $this->transliterateToLatin($name);
        $width = $dimensions[0] ?? 0;
        $height = $dimensions[1] ?? 0;
        $imageNumber = $this->getNextImageNumber($uuid, $type, $name);

        $filename = $imageNumber === 0
            ? "{$transName}.{$ext}"
            : "{$transName}_{$imageNumber}.{$ext}";

        return "/{$uuid}/{$type->code()}/{$date}/{$width}x{$height}/{$filename}";
    }

    /**
     * Возвращает частичный путь для проверки существования изображения
     *
     * @param string $uuid
     * @param string $type
     * @return string
     */
    public function getPartialPath(string $uuid, string $type): string
    {
        return "/{$uuid}/{$type}/}";
    }

    /**
     * Таблица для транслитерации кириллицы в латиницу
     *
     * @param string $text
     * @return string
     */
    private function transliterateToLatin(string $text): string
    {
        $transMap = [
            'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd',
            'е' => 'e', 'ё' => 'yo', 'ж' => 'zh', 'з' => 'z', 'и' => 'i',
            'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n',
            'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't',
            'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch',
            'ш' => 'sh', 'щ' => 'sch', 'ъ' => '', 'ы' => 'y', 'ь' => '',
            'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
            'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D',
            'Е' => 'E', 'Ё' => 'YO', 'Ж' => 'ZH', 'З' => 'Z', 'И' => 'I',
            'Й' => 'Y', 'К' => 'K', 'Л' => 'L', 'М' => 'M', 'Н' => 'N',
            'О' => 'O', 'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T',
            'У' => 'U', 'Ф' => 'F', 'Х' => 'H', 'Ц' => 'TS', 'Ч' => 'CH',
            'Ш' => 'SH', 'Щ' => 'SCH', 'Ъ' => '', 'Ы' => 'Y', 'Ь' => '',
            'Э' => 'E', 'Ю' => 'YU', 'Я' => 'YA',
        ];

        $result = strtr($text, $transMap);
        $result = preg_replace('/[^a-zA-Z0-9\-_]/', '', $result);

        return substr(strtolower($result), 0, 25);
    }

    /**
     * Генерация пути для изображения в формате *.webp
     *
     * @param string $originalPath
     * @return string
     */
    public function generateWebpPath(string $originalPath): string
    {
        return preg_replace('/\.(jpg|jpeg|png)$/i', '.webp', $originalPath);
    }

    /**
     * Получение следующего номера изображения для сохранения в существующей директории
     *
     * @param string $uuid
     * @param ImageType $type
     * @param string $name
     * @return int
     */
    public function getNextImageNumber(string $uuid, ImageType $type, string $name): int
    {
        $date = date('Ymd');
        $transName = $this->transliterateToLatin($name);

        $existingImages = ProductsImages::query()->where('productId', $uuid)
            ->where('typeId', $type->code())
            ->where('createdAt', time())
            ->get();

        $maxNumber = 0;
        $pattern = "/{$uuid}/{$type->code()}/{$date}/";

        foreach ($existingImages as $image) {
            foreach ($image->paths as $path) {
                if (str_starts_with($path, $pattern)) {
                    // Берем номер из имени файла
                    if (preg_match("/{$transName}_(\d+)\./", $path, $matches)) {
                        $maxNumber = max($maxNumber, (int) $matches[1]);
                        $maxNumber++;
                    }
                }
            }
        }

        return $maxNumber;
    }
}
