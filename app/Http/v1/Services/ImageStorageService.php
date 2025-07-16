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
    public function store(string $image, string $path, array $options = ['public']): int|false
    {
        if (!$this->disk->put($path, $image, $options)) {
            return false;
        }

        return $this->disk->size($path);
    }

    /**
     * Возвращает массив всех файлов пути
     *
     * @param string $path
     * @return array
     */
    public function getAllFiles(string $path): array
    {
        return $this->disk->allFiles($path);
    }

    /**
     * Удаляет файл и пустые родительские директории
     *
     * @param string $partialPath
     */
    public function deleteAndPrune(string $partialPath): void
    {
        if (!$this->disk->exists($partialPath)) {
            return;
        }

        if (!$this->disk->delete($partialPath)) {
            Log::warning('Ошибка удаления файла: '.$partialPath);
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

    /**
     * Создает временную директорию с нужными правами
     *
     * @param string $path
     * @return void
     */
    public function createDir(string $path): void
    {
        if (!$this->disk->exists($path)) {
            $this->disk->makeDirectory($path);
        }

        $this->setDirPermissions($path);
    }

    public function setDirPermissions(string $path, int $permissions = 0777): void
    {
        $pathParts = explode('/', $path);
        $currentPath = '';

        foreach ($pathParts as $part) {
            $currentPath .= $part.'/';
            $fullPath = $this->disk->path(rtrim($currentPath, '/'));

            if (is_dir($fullPath)) {
                chmod($fullPath, $permissions);
            }
        }
    }

    /**
     * Возвращает url изображения
     *
     * @param string $path
     * @return string
     */
    public function getUrlByPath(string $path): string
    {
        return $this->disk->url($path);
    }
}
