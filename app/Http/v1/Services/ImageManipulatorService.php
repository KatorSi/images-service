<?php

namespace App\Http\v1\Services;

use App\Http\v1\Exceptions\RestException;
use Exception;
use Illuminate\Http\UploadedFile;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;

class ImageManipulatorService
{
    private ImageManager $manager;

    /**
     * Конструктор сервиса
     */
    public function __construct()
    {
        $this->manager = new ImageManager(new Driver());
    }

    /**
     * Создает экземпляр изображения из файла|строки
     *
     * @param string|UploadedFile $source
     * @return ImageInterface
     */
    public function read(string|UploadedFile $source): ImageInterface
    {
        $readable = ($source instanceof UploadedFile) ? $source->getContent() : $source;
        try {
            return $this->manager->read($readable);
        } catch (Exception $e) {
            throw new RestException('Изображение невозможно прочитать. Ошибка: '.$e->getMessage(), 400);
        }
    }

    /**
     * Изменяет размер изображения
     *
     * @param ImageInterface $image
     * @param int $width
     * @param int $height
     * @return ImageInterface
     */
    public function resize(ImageInterface $image, int $width, int $height): ImageInterface
    {
        return (clone $image)->resize($width, $height);
    }

    /**
     * Оптимизирует изображение
     *
     * @param ImageInterface $image
     * @param int $quality
     * @return ImageInterface
     */
    public function optimize(ImageInterface $image, int $quality = 70): ImageInterface
    {
        $ext = $this->getImageExtension($image);
        $encodedImage = match ($ext) {
            'png' => $image->toPng(indexed: true),
            'webp' => $image->toWebp(quality: $quality),
            default => $image->toJpeg(quality: $quality, progressive: true),
        };

        return $this->read($encodedImage);
    }

    /**
     * Конвертирует изображение в WebP
     *
     * @param ImageInterface $image
     * @return ImageInterface
     */
    public function convertToWebp(ImageInterface $image): ImageInterface
    {
        return $this->read((clone $image)->toWebp());
    }

    /**
     * Конвертирует изображение в Png
     *
     * @param ImageInterface $image
     * @return ImageInterface
     */
    public function convertToPng(ImageInterface $image): ImageInterface
    {
        return $this->read((clone $image)->toPng());
    }

    /**
     * Конвертирует изображение в Jpg
     *
     * @param ImageInterface $image
     * @return ImageInterface
     */
    public function convertToJpg(ImageInterface $image): ImageInterface
    {
        return $this->read((clone $image)->toJpg());
    }

    /**
     * Получает расширение изображения
     *
     * @param ImageInterface $image
     * @return string
     */
    public function getImageExtension(ImageInterface $image): string
    {
        return match ($image->origin()->mediaType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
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
}
