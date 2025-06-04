<?php

namespace App\Http\v1\Helpers;

use App\Models\ProductsImages;

class ImagePathGenerator
{
    /**
     * Генерация путей для изображений
     *
     * @param string $uuid
     * @param int $type
     * @param string $name
     * @param array $dimensions
     * @param string $ext
     * @param int $imageNumber
     * @return string
     */
    public function generatePath(
        string $uuid,
        int $type,
        string $name,
        array $dimensions,
        string $ext,
        int $imageNumber = 0
    ): string {
        // $typeNumber = 1; // TODO: достать, когда тип будет в виде класса или типо того (мб просто номер уже будет)
        $date = date('Ymd');
        $transName = $this->transliterateToLatin($name);
        $width = $dimensions['width'] ?? 0;
        $height = $dimensions['height'] ?? 0;

        $filename = $imageNumber === 0
            ? "{$transName}.{$ext}"
            : "{$transName}_{$imageNumber}.{$ext}";

        return "/{$uuid}/{$type}/{$date}/{$width}x{$height}/{$filename}";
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
     * @param int $type
     * @param string $name
     * @return int
     */
    public function getNextImageNumber(string $uuid, int $type, string $name): int
    {
        // $typeNumber = 1; // TODO: достать из класса или передать фактический номер
        $date = date('Ymd');
        $transName = $this->transliterateToLatin($name);

        $existingImages = ProductsImages::query()->where('product_id', $uuid)
            ->where('typeId', $type)
            ->whereDate('createdAt', time())
            ->get();

        $maxNumber = 0;
        $pattern = "/{$uuid}/{$type}/{$date}/";

        foreach ($existingImages as $image) {
            foreach ($image->paths as $path) {
                if (str_starts_with($path, $pattern)) {
                    // Берем номер из имени файла
                    if (preg_match("/{$transName}_(\d+)\./", $path, $matches)) {
                        $maxNumber = max($maxNumber, (int) $matches[1]);
                    }
                }
            }
        }

        return $maxNumber + 1;
    }
}
