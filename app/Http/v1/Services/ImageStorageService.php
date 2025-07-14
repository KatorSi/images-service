<?php

namespace App\Http\v1\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImageStorageService
{
    private Filesystem $disk;

    public function __construct()
    {
        $this->disk = Storage::disk('public');
    }

    /**
     * Сохраняет файл и возвращает размер
     *
     * @param string $image
     * @param string $path
     * @param array $options
     * @return int|false
     */
    public function store(string $image, string $path, array $options = []): int|false
    {
        if (!$this->disk->put($path, $image, $options)) {
            return false;
        }

        return $this->disk->size($path);
    }

    /**
     * Возвращает массив всех изображений товара
     *
     * @param string $path
     * @return array
     */
    public function getAllFiles(string $path): array
    {
        return $this->disk->allFiles($path);
    }

    /**
     * Удаляет файл и пустые родительские директории.
     *
     * @param string $partialPath Относительный путь к папке, где могут быть файлы.
     */
    public function deleteAndPrune(string $partialPath): void
    {
        if (!$this->disk->exists($partialPath)) {
            return;
        }

        try {// тут надо проверять false
            $this->disk->delete($partialPath);
        } catch (\Exception $e) {
            Log::warning('Ошибка удаления файла: '.$e->getMessage());
            return;
        }

        $currentDirectory = $partialPath;
        while ($currentDirectory && $currentDirectory !== '.') {
            $files = $this->disk->files($currentDirectory);
            $directories = $this->disk->directories($currentDirectory);

            if (empty($files) && empty($directories)) {
                $this->disk->deleteDirectory($currentDirectory);

                $currentDirectory = dirname($currentDirectory);
            } else {
                break;
            }
        }
    }

    /**
     * Получает размер файла по относительному пути.
     */
    public function size(string $path): int
    {
        return $this->disk->size($path);
    }
}
