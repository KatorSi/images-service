<?php

namespace App\Http\v1\Services;

use App\Http\v1\Dto\Images\CreateImageRequestDTO;
use App\Http\v1\Dto\Images\ImageDto;
use App\Http\v1\Dto\Images\ImageRequestDTO;
use App\Http\v1\Dto\Images\ImageResponseDTO;
use App\Http\v1\Enums\ImageSize;
use App\Http\v1\Enums\ImageType;
use App\Http\v1\Exceptions\RestException;
use App\Http\v1\Helpers\ImagePathGenerator;
use App\Http\v1\Jobs\Images\ImageResizeJob;
use App\Models\ImageProcessChain;
use App\Models\Images;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;

class ImageProcessorService
{
    /** @var ImagePathGenerator */
    private ImagePathGenerator $imagePathGenerator;

    /** @var ImageManager */
    private ImageManager $manager;

    /** @var Filesystem */
    private Filesystem $disk;

    /**
     * Конструктор сервиса
     *
     * @param ImagePathGenerator $imagePathGenerator
     */
    public function __construct(ImagePathGenerator $imagePathGenerator)
    {
        $this->imagePathGenerator = $imagePathGenerator;
        $this->manager = new ImageManager(new Driver());
        $this->disk = Storage::disk('local');
    }

    /**
     * Запуск заданий на создание изображений
     *
     * @param CreateImageRequestDTO $requestDTO
     * @return ImageResponseDTO
     */
    public function createImages(CreateImageRequestDTO $requestDTO): ImageResponseDTO
    {
        // создаем новую цепочку заданий (вынести в отдельную функцию)
        $chainUuid = Str::uuid();
        $chain = new ImageProcessChain([
            'id' => $chainUuid,
            'currentStep' => 'start',
            'status' => 'waiting',
        ]);

        $imageResponseDto = new ImageResponseDTO(
            uuid: $chain->id,
            productId: $requestDTO->productId,
            typeId: $requestDTO->typeId,
            images: []
        );

        // сохраняем сорцы. Запускаем первую джобу в цепочке
        // имя может измениться, если это доп картинка!!!
        foreach ($requestDTO->images as $image) {
            $savePath = $this->imagePathGenerator->generatePath(
                $requestDTO->productId,
                $requestDTO->typeId,
                $requestDTO->name,
                $image->dimensions,
                $image->ext
            );
            if (!$this->saveImageToFilesystem($image, $savePath)) {
                $imageResponseDto->addError(['code' => 400, 'message' => 'Не удалось сохранить изображение на диск']);
            }
            $dbImage = $this->saveImageToDatabase(
                [
                    'productId' => $requestDTO->productId,
                    'typeId' => $requestDTO->typeId,
                    'name' => pathinfo($savePath, PATHINFO_FILENAME),
                    'path' => $savePath,
                    'dimension' => $image->dimensions, // там не совсем то, что нужно
                    'ext' => $image->ext,
                    'size' => $image->size,
                ]
            );
            // dd($image->getRealPath());
            $imageDTO = $this->getImageDTO($dbImage);
            $imageResponseDto->images[] = $imageDTO;
        }
        ImageResizeJob::dispatch($imageResponseDto->images, Str::uuid(), $requestDTO->productId, $chainUuid);

        return $imageResponseDto;
    }

    /**
     * Сохраняет изображение в файловой системе
     *
     * @param UploadedFile|string $image
     * @param string $path
     * @return bool
     */
    public function saveImageToFilesystem(UploadedFile|string $image, string $path): bool
    {
        return $this->disk->put($path, $image);
    }

    /**
     * Сохранение изображения в БД
     *
     * @param array<string, int|string> $data
     * @return Images
     */
    public function saveImageToDatabase(array $data): Images
    {
        return new Images(...$data);
    }

    /**
     * Возвращает DTO изображения
     *
     * @param Images $image
     * @return ImageDto
     */
    public function getImageDTO(Images $image): ImageDto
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

    /**
     * Создание изображений под разные размеры
     *
     * @param ImageDto $image
     * @return ImageDto
     */
    public function performResize(ImageDto $image): ImageDto
    {
        $sourceImage = $this->manager->read($image->path);
        foreach (ImageSize::getAllDimensions() as $dimension) {
            [$width, $height] = $dimension;
            $resizeImage = clone $sourceImage;
            $resizeImage->resize($width, $height);
            $image->resized[$width.'x'.$height] = $resizeImage;
        }
        return $image;
    }

    /**
     * Оптимизация изображений нужным кодировщиком
     *
     * @param ImageDto $image
     * @param int $quality
     * @return ImageDto
     */
    public function performOptimization(ImageDto $image, int $quality = 85): ImageDto
    {
        // в дальнейшем можно добавить дополнительные фильтры для оптимизации
        $sourceImage = $this->manager->read($image->path);
        $image->optimized[] = match ($image->ext) {
            'png' => $sourceImage->toPng(compression: 9),
            'webp' => $sourceImage->toWebp(quality: $quality),
            default => $sourceImage->toJpeg(quality: $quality, progressive: true),
        };
        return $image;
    }

    /**
     * Сохранение изображений в базу и файловую систему
     *
     * @param array $imagesData
     * @param ImageInterface $image
     * @return array<int, ImageDto>|false
     */
    public function saveImage(array $imagesData, ImageInterface $image): array|false
    {
        $imagesDto = [];
        foreach ($imagesData as $imageData) {
            $savePath = $this->imagePathGenerator->generatePath(
                $imageData['productId'],
                $imageData['typeId'],
                $imageData['name'],
                $imageData['dimension'],
                $imageData['ext']
            );
            $name = pathinfo($savePath, PATHINFO_FILENAME);
            if (!$this->saveImageToFilesystem($this->getImageString($image), $savePath)) {
                return false;
            }
            $imageData['path'] = $savePath;
            $imageData['name'] = $name;
            $imageModel = $this->saveImageToDatabase($imageData);
            $imagesDto = $this->getImageDTO($imageModel);
        }
        return $imagesDto;
    }

    /**
     * Конвертация изображений в webp-формат
     *
     * @param ImageDto $image
     * @return ImageDto
     */
    public function convertToWebp(ImageDto $image): ImageDto
    {
        $sourceImage = $this->manager->read($image->path);
        $convertedImage = clone $sourceImage;
        $convertedImage->toWebp();
        $image->converted['webp'] = $convertedImage;
        return $image;
    }

    /**
     * Конвертация изображений в png-формат
     *
     * @param ImageDto $image
     * @return ImageDto
     */
    public function convertToPng(ImageDto $image): ImageDto
    {
        $sourceImage = $this->manager->read($image->path);
        $convertedImage = clone $sourceImage;
        $convertedImage->toWebp();
        $image->converted['webp'] = $convertedImage;
        return $image;
    }

    /**
     * Сохранение изображений
     *
     * @param ImageInterface $image
     * @param string $name
     * @param string $productId
     * @param int $typeId
     * @param string $ext
     * @return ImageDto
     */
    /*protected function saveImage(ImageInterface $image, string $name, string $productId, int $typeId, string $ext): ImageDto
    {
        $path = $this->imagePathGenerator->generatePath(
            $productId,
            $typeId,
            $name,
            [$image->width(), $image->height()],
            $ext,
        );

        Storage::disk('local')->put($path, $this->getImageString($image));
        $image->save($path);

        if (ImageType::getTypeByCode($typeId) === ImageType::TYPE_ADDITIONAL) {
            $partialPath = $this->imagePathGenerator->getPartialPath($productId, $typeId);
            $error = !empty(Storage::disk('local')->files($partialPath));
            if ($error) {
                $this->throwNotEmptyDir($partialPath);
            }
        }
        // dd($processedFiles);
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

        return new ImageDto();
    }*/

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
            'webp' => $image->toWebp()->toString(),
            'png' => $image->toPng()->toString(),
            default => $image->toJpeg()->toString()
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
