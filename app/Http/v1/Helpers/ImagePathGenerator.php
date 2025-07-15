<?php

namespace App\Http\v1\Helpers;

use App\Http\v1\Enums\ImageMimes;
use App\Http\v1\Enums\ImageType;
use App\Http\v1\Services\ImageStorageService;
use App\Models\Images;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImagePathGenerator
{
    /** @var ImageStorageService */
    private ImageStorageService $imageStorage;

    /**
     * @param ImageStorageService $imageStorage
     */
    public function __construct(ImageStorageService $imageStorage)
    {
        $this->imageStorage = $imageStorage;
    }

    /**
     * Генерация путей для изображений
     *
     * @param string $uuid
     * @param int $type
     * @param string $name
     * @param array $dimensions
     * @param string $ext
     * @return string
     */
    public function generatePath(
        string $uuid,
        int $type,
        string $name,
        array $dimensions,
        string $ext,
    ): string {
        $date = date('Ymd');
        $transName = $this->transliterateToLatin($name);
        $width = $dimensions[0] ?? 0;
        $height = $dimensions[1] ?? 0;
        $imageNumber = $type === ImageType::TYPE_ADDITIONAL->code() ? $this->getNextImageNumber($uuid, $type) : 0;

        $filename = $imageNumber === 0
            ? "{$transName}.{$ext}"
            : "{$transName}_{$imageNumber}.{$ext}";

        return "/{$uuid}/{$type}/{$date}/{$width}x{$height}/{$filename}";
    }

    /**
     * Возвращает все пути для изображения
     *
     * @param string $productUuid
     * @param int $typeId
     * @param string $imageName
     * @return Collection<int, string>|null
     */
    public function getImagePaths(string $productUuid, int $typeId, string $imageName): ?Collection
    {
        $pattern = "{$productUuid}/{$typeId}/*/*/{$imageName}";
        $allFiles = $this->imageStorage->getAllFiles($productUuid);

        return collect($allFiles)->filter(static function ($file) use ($pattern) {
            return Str::is($pattern, $file);
        });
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

    /**
     * Получение следующего номера изображения для сохранения в существующей директории
     *
     * @param string $uuid
     * @param int $typeId
     * @return int
     */
    public function getNextImageNumber(string $uuid, int $typeId): int
    {
        $latestImageName = Images::query()
            ->whereHas('product', fn ($query) => $query->where('uuid', $uuid))
            ->where('typeId', $typeId)
            ->latest()
            ->value('name');

        if (!$latestImageName) {
            return 1;
        }

        $number = Str::afterLast($latestImageName, '_');

        if (!is_numeric($number)) {
            Log::warning('Изображение: '.$latestImageName.' товара: '.$uuid.' имеет некорректное название');
            return 1;
        }

        return (int) $number + 1;
    }

    /**
     * Возвращает полный путь к файлу
     *
     * @param string $path
     * @return string
     */
    public function getFullPath(string $path): string
    {
        return Storage::disk('public')->path($path);
    }

    /**
     * Возвращает список всех путей изображения
     *
     * @param Images $image
     * @return Collection
     */
    public function getAllImagePaths(Images $image): Collection
    {
        $imagePaths = collect();
        foreach (ImageMimes::getAllMimes() as $mime) {
            $imagePaths = $imagePaths->concat($this->getImagePaths(
                $image->productId,
                $image->typeId,
                $image->name.'.'.$mime,
            )->toArray());
        }
        return $imagePaths;
    }
}
