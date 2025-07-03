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
use App\Models\Images;
use App\Models\ImagesProcessChain;
use App\Models\ProductsImages;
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
        $this->disk = Storage::disk('public');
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
        $chain = ImagesProcessChain::create([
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

            /*$savePath = $this->imagePathGenerator->generatePath(
                $requestDTO->productId,
                $requestDTO->typeId,
                $requestDTO->name,
                $imageDimension,
                $image->extension(),
                true
            );
            if (!$this->saveImageToFilesystem($image, $savePath)) {
                $imageResponseDto->addError(['code' => 400, 'message' => 'Не удалось сохранить изображение на диск']);
            }
            $imageModel = $this->saveImageToDatabase(
                [
                    'productId' => $requestDTO->productId,
                    'typeId' => $requestDTO->typeId,
                    'name' => pathinfo($savePath, PATHINFO_FILENAME),
                    'path' => $savePath,
                    'dimension' => implode('x', $imageDimension),
                    'extension' => $image->extension(),
                    'size' => $image->getSize(),
                ]
            )->refresh();

            $this->saveProductImage(['productId' => $requestDTO->productId, 'imageId' => $imageModel->id, 'typeId' => $requestDTO->typeId]);
            $imageDTO = $this->getImageDTO($imageModel);*/
            $imageResponseDto->images[] = $imageDto;
        }

        ImageResizeJob::dispatch($imageResponseDto->images, Str::uuid(), $requestDTO->productId, $chainUuid);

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
    public function saveImageToFilesystem(UploadedFile|string $image, string $path, array $options = []): bool
    {
        if ($image instanceof UploadedFile) {
            $dir = dirname($path);
            $filename = basename($path);

            return $this->disk->putFileAs($dir, $image, $filename, $options);
        }

        return $this->disk->put($path, $image, $options);
    }

    /**
     * Сохранение изображения в БД
     *
     * @param array<string, int|string> $data
     * @return Images
     */
    public function saveImageToDatabase(array $data): Images
    {
        return Images::create($data);
    }

    /**
     * Создание сущности ProductsImages
     *
     * @param array<string, mixed> $data
     * @return ProductsImages
     */
    public function saveProductImage(array $data): ProductsImages
    {
        return ProductsImages::create($data);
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
     * @param array<int, int> $dimensions
     * @return ImageDto
     */
    public function performResize(ImageDto $image, array $dimensions = []): ImageDto
    {
        $sourceImage = $this->manager->read($this->imagePathGenerator->getFullPath($image->path));
        $dimensions = $dimensions ?: ImageSize::getAllDimensions();
        foreach ($dimensions as $dimension) {
            [$width, $height] = $dimension;
            $resizeImage = clone $sourceImage;
            $image->resized[$width.'x'.$height] = $resizeImage->resize($width, $height);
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
    public function performOptimization(ImageDto $image, int $quality = 70): ImageDto
    {
        // в дальнейшем можно добавить дополнительные фильтры для оптимизации
        $sourceImage = $this->manager->read($this->imagePathGenerator->getFullPath($image->path));
        /* $imagick = $sourceImage->core()->native(); */
        match ($image->ext) {
            'png' => /* $imagick->quantizeImage(256, 13, 0, false, false), */ $sourceImage->toPng(indexed: true),
            // 'webp' => $sourceImage->toWebp(quality: $quality),
            default => /* $imagick->setImageCompressionQuality($quality) */ $sourceImage->toJpeg(quality: $quality, progressive: true),
        };
        $image->optimized[$image->ext] = /* $imagick->getImageBlob(); */ $this->manager->read($sourceImage);

        return $image;
    }

    /**
     * Сохранение изображений в базу и файловую систему
     *
     * @param array<string, mixed> $imageData
     * @param ImageInterface $image
     * @return ImageDto|false
     */
    public function saveImage(array $imageData, ImageInterface $image): ImageDto|false
    {
        $savePath = $this->imagePathGenerator->generatePath(
            $imageData['productId'],
            $imageData['typeId'],
            $imageData['name'],
            $imageData['dimension'],
            $imageData['extension'],
        );
        $name = pathinfo($savePath, PATHINFO_FILENAME);
        if (!$this->saveImageToFilesystem($this->getImageString($image), $savePath)) {
            return false;
        }
        $imageData['path'] = $savePath;
        $imageData['name'] = $name;
        $imageData['dimension'] = implode('x', $imageData['dimension']);
        $imageModel = $this->saveImageToDatabase($imageData)->refresh();

        $this->saveProductImage(['productId' => $imageData['productId'], 'imageId' => $imageModel->id, 'typeId' => $imageData['typeId']]);

        return $this->getImageDTO($imageModel);
    }

    /**
     * Конвертация изображений в webp-формат
     *
     * @param ImageDto $image
     * @return ImageDto
     */
    public function convertToWebp(ImageDto $image): ImageDto
    {
        $sourceImage = $this->manager->read($this->imagePathGenerator->getFullPath($image->path));
        $convertedImage = clone $sourceImage;
        $image->converted['webp'] = $this->manager->read($convertedImage->toWebp());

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
        $sourceImage = $this->manager->read($this->imagePathGenerator->getFullPath($image->path));
        $convertedImage = clone $sourceImage;
        $image->converted['png'] = $this->manager->read($convertedImage->toPng());

        return $image;
    }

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
    public function getFilesize(string $path): int
    {
        return $this->disk->size($path);
    }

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
