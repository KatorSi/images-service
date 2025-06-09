<?php

namespace App\Http\v1\Services;

use App\Http\v1\Dto\Images\ImageDto;
use App\Http\v1\Dto\Images\ImageRequestDTO;
use App\Http\v1\Dto\Images\ImageResponseDTO;
use App\Http\v1\Enums\ImageOperations;
use App\Http\v1\Enums\ImageSize;
use App\Http\v1\Enums\ImageType;
use App\Http\v1\Exceptions\RestException;
use App\Http\v1\Helpers\ImagePathGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\EncodedImageInterface;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Laravel\Facades\Image;

class ImageProcessorService
{
    /** @var ImagePathGenerator */
    private ImagePathGenerator $imagePathGenerator;
    /** @var ImageManager */
    private ImageManager $manager;

    /**
     * Конструктор сервиса
     *
     * @param ImagePathGenerator $imagePathGenerator
     */
    public function __construct(ImagePathGenerator $imagePathGenerator)
    {
        $this->imagePathGenerator = $imagePathGenerator;
        $this->manager = new ImageManager(new Driver());
    }

    /**
     * Обработка изображения
     *
     * @param ImageRequestDTO $request
     * @return ImageResponseDTO
     */
    public function processImage(ImageRequestDTO $request): ImageResponseDTO
    {
        // $disk = Storage::disk('local');
        $processedFiles = $request->images; // $this->convertToEncodedImageInterface($request->images, $disk);
        $type = ImageType::getTypeByCode($request->typeId);
        $dimensions = ImageSize::getDimensionsByType($type);
        if (!$dimensions) {
            foreach ($processedFiles as $file) {
                $dimensions[] = [$file->width(), $file->height()];
            }
        }
        foreach ($request->operations as $operation) {
            match ($operation) {
                ImageOperations::RESIZE => $processedFiles = array_merge(
                    $processedFiles,
                    $this->performResize($processedFiles, $dimensions)
                ),
                ImageOperations::OPTIMIZE => $processedFiles = $this->performOptimization($processedFiles),
                ImageOperations::WEBP => $processedFiles = array_merge( // нужен отдельный метод для конверта в формат
                    $processedFiles,
                    $this->convertToWebp($processedFiles)
                ),
                ImageOperations::SAVE_CREATE => $processedFiles = $this->saveImages($request, $processedFiles, 'create', $type),
                ImageOperations::SAVE_UPDATE => $processedFiles = $this->saveImages($request, $processedFiles, 'update', $type),
                ImageOperations::DELETE => $this->deleteImages($request),
                default => $processedFiles,
            };
        }

        return $this->buildResponseDTO($processedFiles);
    }

    /**
     * Конвертация изображения в ImageInterface
     *
     * @param array<int, UploadedFile> $images
     * @return array<int, ImageInterface>
     */
    protected function convertToEncodedImageInterface(array $images): array
    {
        $processedFiles = [];
        // $manager = new ImageManager(new Driver());
        foreach ($images as $image) { // $image можно (нужно?) сделать DTO'хой
            $processedFiles[] = $this->manager->read($image['tempPath']); // Image::read($disk->path($image['tempPath']));
        }

        return $processedFiles;
    }

    /**
     * Создание изображений под разные размеры
     *
     * @param array<int, UploadedFile> $images
     * @param array<int, array<string, int>> $dimensions
     * @return array<int, ImageInterface>
     */
    protected function performResize(array $images, array $dimensions): array
    {
        $processedFiles = [];
        foreach ($images as $image) {
            foreach ($dimensions as $dimension) {
                [$width, $height] = $dimension;
                $resizeImage = $this->manager->read($image->getPathname());
                $resizeImage->scale($width, $height);

                $processedFiles[] = $resizeImage;
            }
            unset($image);
        }

        return $processedFiles;
    }

    /**
     * Оптимизация изображений нужным кодировщиком
     *
     * @param array<int, ImageInterface> $images
     * @param int $quality
     * @return array<int, EncodedImageInterface>
     */
    protected function performOptimization(array $images, int $quality = 85): array
    {
        // в дальнейшем можно добавить дополнительные фильтры для оптимизации
        foreach ($images as $index => $image) {
            $extension = $image->origin()->fileExtension();
            $images[$index] = $this->manager->read($image->origin()->filePath());
            $images[$index] = match ($extension) {
                'png' => $images[$index]->toPng(compression: 9),
                'webp' => $images[$index]->toWebp(quality: $quality),
                default => $images[$index]->toJpeg(quality: $quality, progressive: true),
            };
            unset($image);
        }

        return $images;
    }

    /**
     * Конвертация изображений в webp-формат
     *
     * @param array<int, UploadedFile> $images
     * @return array
     */
    public function convertToWebp(array $images): array
    {
        $manager = new ImageManager(new Driver());
        foreach ($images as $index => $image) {
            $images[$index] = $manager->read($image->getPathname());
            $images[$index] = $images[$index]->toWebp();
            unset($image);
        }
        return $images;
    }

    /**
     * Сохранение изображений
     *
     * @param ImageRequestDTO $request
     * @param array<int, ImageInterface> $processedFiles
     * @param string $method
     * @param ImageType $type
     * @return array<int, ImageInterface>
     */
    protected function saveImages(ImageRequestDTO $request, array $processedFiles, string $method, ImageType $type): array
    {
        foreach ($processedFiles as $image) {
            if ($method === 'create' && $type !== ImageType::TYPE_ADDITIONAL) {
                $partialPath = $this->imagePathGenerator->getPartialPath($request->productId, $request->typeId);
                $error = !empty(Storage::disk('local')->files($partialPath));
                if ($error) {
                    $this->throwNotEmptyDir($partialPath);
                }
            }
            if ($method === 'update' && $type !== ImageType::TYPE_ADDITIONAL) {
                // удаляем файлы по указанному пути
                $partialPath = $this->imagePathGenerator->getPartialPath($request->productId, $request->typeId);
                Storage::disk('local')->delete($partialPath);
            }
            $path = $this->imagePathGenerator->generatePath(
                $request->productId,
                $type,
                $request->name,
                [$image->width(), $image->height()],
                $this->getImageExtension($image),
            );

            Storage::disk('local')->put($path, $this->getImageString($image));
            $image->save($path);
        }

        return $processedFiles;
    }

    public function buildResponseDTO(array $data): ImageResponseDTO
    {
        $files = [];
        $uuid = $data[0]['uuid'];
        foreach ($data as $imageDto) {
            $files[] = new ImageDTO(
                $imageDto->uuid,
                $imageDto->productId,
                $imageDto->path,
                $imageDto->type,
                $imageDto->size,
                $imageDto->dimension,
                $imageDto->mimeType,
            );
        }

        return new ImageResponseDTO($uuid, $files);
    }

    /**
     * Удаление изображения
     *
     * @param ImageRequestDTO $request
     * @return void
     */
    public function deleteImages(ImageRequestDTO $request): void
    {
        $path = $this->imagePathGenerator->getPartialPath($request->productId, $request->typeId);
        Storage::disk('local')->delete($path);
    }

    /**
     * Получение формата изображения
     *
     * @param ImageInterface $image
     * @return string
     */
    private function getImageExtension(ImageInterface $image): string
    {
        $mimeType = $image->origin()->mediaType();

        return match ($mimeType) {
            'image/webp' => 'webp',
            default => 'jpg'
        };
    }

    /**
     * Возвращает ресурс в зависимости от формата
     *
     * @param ImageInterface $image
     * @return string
     */
    public function getImageString(ImageInterface $image): string
    {
        return match ($this->getImageExtension($image)) {
            'webp' => $image->toWebp(),
            default => $image->toJpeg()
        };
    }

    /**
     * Ошибка не пустой директории
     *
     * @param string $path
     * @return mixed
     */
    public function throwNotEmptyDir(string $path): mixed
    {
        throw new RestException('Директория: '.$path.' не пустая');
    }
}
