<?php

namespace App\Http\v1\Services;

use App\Http\v1\Enums\ImageMimes;
use App\Http\v1\Helpers\ImagePathGenerator;
use App\Models\Images;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageStorageService
{
    /** @var Filesystem */
    private Filesystem $disk;

    /** @var ImagePathGenerator */
    private ImagePathGenerator $pathGenerator;

    public function __construct(
        ImagePathGenerator $imagePathGenerator,
    ) {
        $this->disk = Storage::disk('public');
        $this->pathGenerator = $imagePathGenerator;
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
     * Массовое удаление файлов изображений
     *
     * @param Collection<int, Images> $images
     * @return void
     */
    public function deleteImageFiles(Collection $images): void
    {
        foreach ($images as $image) {
            $imagePaths = $this->getAllImagePaths($image->productId, $image->typeId, $image->name);
            $imagePaths->add($image->path);

            foreach ($imagePaths as $imagePath) {
                $this->deleteAndPrune($imagePath);
            }
        }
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
     * Возвращает url изображения
     *
     * @param string $path
     * @return string
     */
    public function getUrlByPath(string $path): string
    {
        return $this->disk->url($path);
    }

    /**
     * Возвращает все пути для изображения
     *
     * @param string $productUuid
     * @param int $typeId
     * @param string $imageName
     * @return Collection|null
     */
    public function getImagePaths(string $productUuid, int $typeId, string $imageName): ?Collection
    {
        $pattern = $this->pathGenerator->getPattern($productUuid, $typeId, $imageName);
        $allFiles = $this->getAllFiles($productUuid);

        return collect($allFiles)->filter(static function ($file) use ($pattern) {
            return Str::is($pattern, $file);
        });
    }

    /**
     * Возвращает список всех путей изображения
     *
     * @param string $productId
     * @param int $typeId
     * @param string $name
     * @return Collection
     */
    public function getAllImagePaths(string $productId, int $typeId, string $name): Collection
    {
        $imagePaths = collect();
        foreach (ImageMimes::getAllMimes() as $mime) {
            $imagePaths = $imagePaths->concat($this->getImagePaths(
                $productId,
                $typeId,
                $name.'.'.$mime,
            )->toArray());
        }
        return $imagePaths;
    }

    /**
     * Возвращает все url'ы изображения
     *
     * @param string $productId
     * @param int $typeId
     * @param string $name
     * @return Collection
     */
    public function getAllImageUrls(string $productId, int $typeId, string $name): Collection
    {
        $imageUrls = collect();
        $imagePaths = $this->getAllImagePaths($productId, $typeId, $name);
        foreach ($imagePaths as $imagePath) {
            $imageUrls = $imageUrls->add($this->getUrlByPath($imagePath));
        }
        return $imageUrls;
    }

    /**
     * Генерация пути к изображению
     *
     * @param string $productId
     * @param int $typeId
     * @param string $name
     * @param array $dimension
     * @param string $ext
     * @return string
     */
    public function generateImagePath(string $productId, int $typeId, array $dimension, string $ext): string
    {
        return $this->pathGenerator->generatePath(
            $productId,
            $typeId,
            $dimension,
            $ext
        );
    }

    /**
     * Возвращает полный путь к файлу
     *
     * @param string $path
     * @return string
     */
    public function getFullPath(string $path): string
    {
        return $this->disk->path($path);
    }

    /**
     * Изменение формата файла в пути
     *
     * @param string $path
     * @param string $extension
     * @return string
     */
    public function changeExtensionPath(string $path, string $extension): string
    {
        return $this->pathGenerator->changeExtensionPath($path, $extension);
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
        return $this->pathGenerator->changeDimensionPath($originalPath, $oldDim, $newDim);
    }
}
