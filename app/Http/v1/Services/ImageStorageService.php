<?php

namespace App\Http\v1\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use SplFileInfo;

class ImageStorageService
{
    private Filesystem $disk;

    public function __construct()
    {
        $this->disk = Storage::disk('public');
    }

    public function store(UploadedFile|string $image, string $path, array $options = []): bool
    {
        if ($image instanceof UploadedFile) {
            $dir = dirname($path);
            $filename = basename($path);

            return $this->disk->putFileAs($dir, $image, $filename, $options);
        }

        return $this->disk->put($path, $image, $options);
    }

    /**
     * Удаляет файл и пустые родительские директории.
     *
     * @param string $partialPath Относительный путь к папке, где могут быть файлы.
     * @param string $filename Имя файла для удаления.
     */
    public function deleteAndPrune(string $partialPath, string $filename): void
    {
        $baseSearchPath = $this->disk->path($partialPath);

        if (!File::isDirectory($baseSearchPath)) {
            return;
        }

        $filesToDelete = collect(File::allFiles($baseSearchPath))
            ->filter(fn (SplFileInfo $file) => $file->getFilename() === $filename);

        if ($filesToDelete->isEmpty()) {
            return;
        }

        $parentDirectories = $filesToDelete
            ->map(fn (SplFileInfo $file) => $file->getPath())
            ->unique()->toArray();

        $filesToDelete->each(function (SplFileInfo $file) {
            $relativePath = ltrim(
                str_replace($this->disk->path(''), '', $file->getRealPath()),
                '/'
            );
            $this->disk->delete($relativePath);
        });

        usort($parentDirectories, fn ($a, $b) => strlen($b) <=> strlen($a));

        foreach ($parentDirectories as $directory) {
            $filesInDir = $this->disk->files(str_replace($this->disk->path(''), '', $directory));
            $dirsInDir = $this->disk->directories(str_replace($this->disk->path(''), '', $directory));

            if (empty($filesInDir) && empty($dirsInDir)) {
                $this->disk->deleteDirectory(str_replace($this->disk->path(''), '', $directory));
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
