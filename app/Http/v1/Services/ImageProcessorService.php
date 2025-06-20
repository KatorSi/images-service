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
use Intervention\Image\Interfaces\EncodedImageInterface;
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
            ImageResizeJob::dispatch($imageDTO, Str::uuid(), $chainUuid);
        }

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

    public function saveImage(ImageDto $imageDto, ImageInterface $image): ImageDto|false
    {
        $dimension = [$image->width(), $image->height()];
        $savePath = $this->imagePathGenerator->generatePath(
            $imageDto->productId,
            $imageDto->typeId,
            $imageDto->name,
            $dimension,
            $imageDto->ext
        );
        $name = pathinfo($savePath, PATHINFO_FILENAME);
        if (!$this->saveImageToFilesystem($this->getImageString($image), $savePath)) {
            return false;
        }
        $imageDto->path = $savePath;
        $imageDto->name = $name;
        $imageDto->dimension = $dimension;
        $imageModel = $this->saveImageToDatabase(...$imageDto->toArray());
        return $this->getImageDTO($imageModel);
    }

    /**
     * Конвертация изображений в webp-формат
     *
     * @param array<int, ImageInterface> $images
     * @return array<int, EncodedImageInterface>
     */
    public function convertToWebp(array $images): array
    {
        foreach ($images as $index => $image) {
            $images[$index] = $this->manager->read($image->origin()->filePath());
            $images[$index] = $images[$index]->toWebp();
            unset($image);
        }

        return $images;
    }

    /**
     * Конвертация изображений в png-формат
     *
     * @param array<int, ImageInterface> $images
     * @return array<int, EncodedImageInterface>
     */
    public function convertToPng(array $images): array
    {
        foreach ($images as $index => $image) {
            $images[$index] = $this->manager->read($image->origin()->filePath());
            $images[$index] = $images[$index]->toPng();
            unset($image);
        }

        return $images;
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
