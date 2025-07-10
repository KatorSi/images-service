<?php

namespace App\Http\v1\Services;

use App\Http\v1\Dto\Images\CreateImageRequestDTO;
use App\Http\v1\Dto\Images\ImageDto;
use App\Http\v1\Dto\Images\ImageRequestDTO;
use App\Http\v1\Dto\Images\ImageResponseDTO;
use App\Http\v1\Dto\Images\UpdateImageRequestDTO;
use App\Http\v1\Enums\ImageSize;
use App\Http\v1\Enums\ImageType;
use App\Http\v1\Helpers\ImagePathGenerator;
use App\Http\v1\Jobs\Images\ImageResizeJob;
use App\Models\Images;
use App\Models\ImagesProcessChain;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Intervention\Image\Interfaces\ImageInterface;
use SplFileInfo;

class ImageProcessorService
{
    private ImageStorageService $imageStorage;

    private ImageManipulatorService $imageManipulator;

    private ImagePathGenerator $imagePathGenerator;

    /**
     * @param ImageStorageService $imageStorage
     * @param ImageManipulatorService $imageManipulator
     * @param ImagePathGenerator $imagePathGenerator
     */
    public function __construct(
        ImageStorageService $imageStorage,
        ImageManipulatorService $imageManipulator,
        ImagePathGenerator $imagePathGenerator
    ) {
        $this->imageStorage = $imageStorage;
        $this->imageManipulator = $imageManipulator;
        $this->imagePathGenerator = $imagePathGenerator;
    }

    /**
     * Запуск заданий на создание изображений
     *
     * @param CreateImageRequestDTO $requestDTO
     * @return ImageResponseDTO
     */
    public function createImages(CreateImageRequestDTO $requestDTO): ImageResponseDTO
    {
        $chain = ImagesProcessChain::createProcessingChain();

        $imageResponseDto = $this->processAndStoreImage($requestDTO, $chain->id);

        ImageResizeJob::dispatch($imageResponseDto->images, Str::uuid(), $requestDTO->productId, $chain->id);

        return $imageResponseDto;
    }

    /**
     * Обновление конкретного изображения
     *
     * @param UpdateImageRequestDTO $requestDTO
     * @return ImageResponseDTO
     */
    public function updateImage(UpdateImageRequestDTO $requestDTO): ImageResponseDTO
    {
        $chain = ImagesProcessChain::createProcessingChain();

        $images = $requestDTO->uuid ?
            Images::query()->findOrFail($requestDTO->uuid) :
            Images::getProductImagesByTypeId($requestDTO->productId, $requestDTO->typeId);
        if (empty($images)) {
            abort(404, 'Изображения не найдены');
        }

        $this->deleteImages($images);

        $imageResponseDto = $this->processAndStoreImage($requestDTO, $chain->id);

        ImageResizeJob::dispatch($imageResponseDto->images, Str::uuid(), $requestDTO->productId, $chain->id);

        return $imageResponseDto;
    }

    /**
     * Сохраняет изображение в файловой системе
     *
     * @param UploadedFile|string $image
     * @param string $path
     * @param array $options
     * @return bool
     */
    /*public function saveImageToFilesystem(UploadedFile|string $image, string $path, array $options = []): bool
    {
        if ($image instanceof UploadedFile) {
            $dir = dirname($path);
            $filename = basename($path);

            return $this->disk->putFileAs($dir, $image, $filename, $options);
        }

        return $this->disk->put($path, $image, $options);
    }*/

    /**
     * Сохранение изображения в БД
     *
     * @param array<string, int|string> $data
     * @return Images
     */
    /*public function saveImageToDatabase(array $data): Images
    {
        try {
            $image = DB::transaction(static function () use ($data) {
                $image = Images::create($data);
                $image->product()->associate($image->productId);

                return $image;
            });
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            abort(400, 'Ошибка сохранения изображения');
        }

        return $image;
    }*/

    /**
     * Удаление изображений и связей
     *
     * @param array<int, Images> $images
     * @return void
     */
    public function deleteImages(array $images): void
    {
        foreach ($images as $image) {
            $partialPath = $this->imagePathGenerator->getPartialPath($image->productId, $image->typeId);
            $this->imageStorage->deleteAndPrune($partialPath, $image->name.'.'.$image->extension);
            Images::deleteImage($image);
        }
    }

    /**
     * Удаление изображения и связи из БД
     *
     * @param Images $image
     * @return void
     */
    /*public function deleteImageFromDatabase(Images $image): void
    {
        try {
            DB::transaction(static function () use ($image) {
                $image->product()->dissociate();
                $image->delete();
            });
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            abort(400, 'Ошибка удаления изображения из базы данных');
        }
    }*/

    /**
     * Удаление изображений из файловой системы
     *
     * @param string $productId
     * @param int $typeId
     * @param string $filename
     * @return void
     */
    /*public function deleteImageFromDisk(string $productId, int $typeId, string $filename): void
    {
        try {
            $partialPath = $this->imagePathGenerator->getPartialPath($productId, $typeId);
            $this->deleteFilesAndPruneEmptyDirectories($partialPath, $filename);
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            abort(400, 'Ошибка удаления изображения из файловой системы');
        }
    }*/

    /**
     * Рекурсивное удаление изображений и пустых каталогов
     *
     * @param string $partialPath
     * @param string $filename
     * @return bool
     */
    /*public function deleteFilesAndPruneEmptyDirectories(string $partialPath, string $filename): bool
    {
        // 1. Собираем полный путь. Безопаснее всего работать внутри storage_path()
        $baseSearchPath = $this->disk->path($partialPath);
        if (!File::isDirectory($baseSearchPath)) {
            return false;
        }

        // 2. Находим все файлы рекурсивно и фильтруем их по имени.
        $filesToDelete = collect(File::allFiles($baseSearchPath))
            ->filter(function (SplFileInfo $file) use ($filename) {
                return $file->getFilename() === $filename;
            });

        if ($filesToDelete->isEmpty()) {
            return false;
        }

        // 3. Собираем уникальные родительские директории перед удалением файлов.
        $parentDirectories = $filesToDelete
            ->map(fn (SplFileInfo $file) => $file->getPath())
            ->unique()
            ->toArray();

        // 4. Удаляем найденные файлы.
        foreach ($filesToDelete as $file) {
            $this->disk->delete($file->getRealPath());
            // File::delete($file->getRealPath());
        }

        // 5. Сортируем директории по длине пути в обратном порядке (от самых глубоких).
        // Это ГЛАВНЫЙ трюк, чтобы правильно удалить вложенные пустые папки.
        usort($parentDirectories, function ($a, $b) {
            return strlen($b) <=> strlen($a);
        });

        // 6. Проверяем каждую директорию и удаляем, если она пуста.
        foreach ($parentDirectories as $directory) {
            // File::allFiles() вернет пустой массив, если папка пуста.
            // Мы также должны убедиться, что нет и других папок внутри.
            // Простой способ проверить, пуста ли директория - посчитать элементы в ней.
            if (count(File::glob($directory.'/*')) === 0) {
                File::deleteDirectory($directory);
            }
        }

        return true;
    }*/

    /**
     * Создание изображений под разные размеры
     *
     * @param ImageDto $image
     * @param array<int, int> $dimensions
     * @return ImageDto
     */
    /*public function performResize(ImageDto $image, array $dimensions = []): ImageDto
    {
        $sourceImage = $this->manager->read($this->imagePathGenerator->getFullPath($image->path));
        $dimensions = $dimensions ?: ImageSize::getAllDimensions();
        foreach ($dimensions as $dimension) {
            [$width, $height] = $dimension;
            $resizeImage = clone $sourceImage;
            $image->resized[$width.'x'.$height] = $resizeImage->resize($width, $height);
        }

        return $image;
    }*/

    /**
     * Оптимизация изображений нужным кодировщиком
     *
     * @param ImageDto $image
     * @param int $quality
     * @return ImageDto
     */
    //    public function performOptimization(ImageDto $image, int $quality = 70): ImageDto
    //    {
    //        // в дальнейшем можно добавить дополнительные фильтры для оптимизации
    //        $sourceImage = $this->manager->read($this->imagePathGenerator->getFullPath($image->path));
    //        /* $imagick = $sourceImage->core()->native(); */
    //        match ($image->ext) {
    //            'png' => /* $imagick->quantizeImage(256, 13, 0, false, false), */ $sourceImage->toPng(indexed: true),
    //            // 'webp' => $sourceImage->toWebp(quality: $quality),
    //            default => /* $imagick->setImageCompressionQuality($quality) */ $sourceImage->toJpeg(quality: $quality, progressive: true),
    //        };
    //        $image->optimized[$image->ext] = /* $imagick->getImageBlob(); */ $this->manager->read($sourceImage);
    //
    //        return $image;
    //    }

    /**
     * Сохранение изображений в базу и файловую систему
     *
     * @param array<string, mixed> $imageData
     * @param string $image
     * @return Images
     */
    public function saveImage(array $imageData, string $image): Images
    {
        if (empty($imageData['path'])) {
            $savePath = $this->generateImagePath(
                $imageData['productId'],
                $imageData['typeId'],
                $imageData['name'],
                $imageData['dimension'],
                $imageData['extension'],
            );
            $name = pathinfo($savePath, PATHINFO_FILENAME);
            $imageData['path'] = $savePath;
            $imageData['name'] = $name;
        }
        $this->imageStorage->store($image, $imageData['path']);
        /*if (!$this->saveImageToFilesystem($this->getImageString($image), $imageData['path'])) {
            return false;
        }*/
        $imageData['dimension'] = implode('x', $imageData['dimension']);

        return Images::saveImage($imageData);
        // $imageModel = $this->saveImageToDatabase($imageData)->refresh();

        // $this->saveProductImage(['productId' => $imageData['productId'], 'imageId' => $imageModel->id, 'typeId' => $imageData['typeId']]);

        // return $this->getImageDTO($imageModel);
    }

    /**
     * Конвертация изображений в webp-формат
     *
     * @param ImageDto $image
     * @return ImageDto
     */
    /*public function convertToWebp(ImageDto $image): ImageDto
    {
        $sourceImage = $this->manager->read($this->imagePathGenerator->getFullPath($image->path));
        $convertedImage = clone $sourceImage;
        $image->converted['webp'] = $this->manager->read($convertedImage->toWebp());

        return $image;
    }*/

    /**
     * Конвертация изображений в png-формат
     *
     * @param ImageDto $image
     * @return ImageDto
     */
    /*    public function convertToPng(ImageDto $image): ImageDto
        {
            $sourceImage = $this->manager->read($this->imagePathGenerator->getFullPath($image->path));
            $convertedImage = clone $sourceImage;
            $image->converted['png'] = $this->manager->read($convertedImage->toPng());

            return $image;
        }*/

    /**
     *
     *
     * @param string $productId
     * @param int $typeId
     * @param string $name
     * @param array $dimension
     * @param string $ext
     * @return string
     */
    public function generateImagePath(string $productId, int $typeId, string $name, array $dimension, string $ext): string
    {
        return $this->imagePathGenerator->generatePath(
            $productId,
            $typeId,
            $name,
            $dimension,
            $ext
        );
    }

    /**
     * Получает размер файла по относительному пути
     *
     * @param string $path
     * @return int
     */
    /*public function getFilesize(string $path): int
    {
        return $this->disk->size($path);
    }*/

    /*public function buildResponseDTO(ImageRequestDTO $requestDTO, string $chainUuid): ImageResponseDTO
    {
        $imageResponseDto = new ImageResponseDTO(
            uuid: $chainUuid,
            productId: $requestDTO->productId,
            typeId: $requestDTO->typeId,
            images: []
        );

        foreach ($requestDTO->images as $image) {
            $imageDimension = [$image->dimensions()[0], $image->dimensions()[1]];
            $imageData = [
                'productId' => $requestDTO->productId,
                'name' => $requestDTO->name,
                'dimension' => $imageDimension,
                'size' => $image->getSize(),
                'extension' => $image->extension(),
            ];
            $imageInterface = $this->manager->read($image->path());
            if (ImageType::TYPE_MAIN->code() === $requestDTO->typeId) {
                $imageData['typeId'] = ImageType::TYPE_ORIGINAL->code();
                $this->saveImage($imageData, $imageInterface);
            }
            $imageData['typeId'] = $requestDTO->typeId;
            $imageDto = $this->saveImage($imageData, $imageInterface);

            $imageResponseDto->images[] = $imageDto;
        }

        return $imageResponseDto;
    }*/

    /**
     * Обрабатывает, сохраняет и формирует DTO для ответа
     *
     * @param ImageRequestDTO $requestDTO
     * @param string $chainId
     * @return ImageResponseDTO
     */
    private function processAndStoreImage(ImageRequestDTO $requestDTO, string $chainId): ImageResponseDTO
    {
        $responseDto = new ImageResponseDTO(
            uuid: $chainId,
            productId: $requestDTO->productId,
            typeId: $requestDTO->typeId,
            images: []
        );

        foreach ($requestDTO->images as $uploadedFile) {
            $imageInstance = $this->imageManipulator->read($uploadedFile);
            $imageString = $this->imageManipulator->getImageString($imageInstance);

            $imageData = [
                'productId' => $requestDTO->productId,
                'name' => pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME),
                'dimension' => [$imageInstance->width(), $imageInstance->height()],
                'size' => $uploadedFile->getSize(),
                'extension' => $uploadedFile->getClientOriginalExtension(),
            ];

            // Если тип главный, сохраняем сначала оригинал
            if (ImageType::TYPE_MAIN->code() === $requestDTO->typeId) {
                $originalData = $imageData;
                $originalData['typeId'] = ImageType::TYPE_ORIGINAL->code();
                $this->saveImage($originalData, $imageString);
            }

            // Сохраняем главный файл (или не главный, если тип другой)
            $imageData['typeId'] = $requestDTO->typeId;
            $imageModel = $this->saveImage($imageData, $imageString);

            $responseDto->images[] = $this->buildImageDto($imageModel);
        }

        return $responseDto;
    }

    /**
     * Сборка DTO из модели
     *
     * @param Images $image
     * @return ImageDto
     */
    private function buildImageDto(Images $image): ImageDto
    {
        return new ImageDto(
            name: $image->name,
            path: $image->path,
            typeId: $image->typeId,
            productId: $image->productId,
            ext: $image->extension,
            size: $image->size,
            dimension: $image->getArrayDimension(),
        );
    }
}
