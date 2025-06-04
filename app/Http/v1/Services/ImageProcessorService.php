<?php

namespace App\Http\v1\Services;

use App\Http\v1\Dto\ImageDto;
use App\Http\v1\Dto\Images\ImageRequestDTO;
use App\Http\v1\Dto\Images\ImageResponseDTO;
use App\Http\v1\Enums\ImageType;
use App\Http\v1\Helpers\ImagePathGenerator;
use Intervention\Image\Laravel\Facades\Image;

class ImageProcessorService
{
    /** @var ImagePathGenerator */
    private ImagePathGenerator $imagePathGenerator;

    private const array OPERATIONS = [
        'create',
        'resize',
        'optimize',
        'webp',
    ];

    /**
     * Конструктор сервиса
     *
     * @param ImagePathGenerator $imagePathGenerator
     */
    public function __construct(ImagePathGenerator $imagePathGenerator)
    {
        $this->imagePathGenerator = $imagePathGenerator;
    }

    /**
     * Обработка изображения
     *
     * @param ImageRequestDTO $request
     * @return ImageResponseDTO
     */
    public function processImage(ImageRequestDTO $request): ImageResponseDTO
    {
        $processedFiles = [];
        // создаем под этот вид картинки
        $type = ImageType::from($request->typeId);
        foreach (self::OPERATIONS as $operation) {
            match ($operation) {
                'resize' => array_merge(
                    $processedFiles,
                    $this->performResize($request, $type)
                ),
            };
        }
    }

    /**
     * Создание изображения
     *
     * @param ImageDto $imageDto
     * @return ImageDto
     */
    public function createImage(ImageDto $imageDto): ImageDto
    {
        // TODO: операция создания изображения
        return new ImageDto(...$imageDto->toArray());
    }

    /**
     * Удаление изображения
     *
     * @param ImageDto $imageDto
     * @return ImageDto
     */
    public function deleteImage(ImageDto $imageDto): ImageDto
    {
        // TODO: процесс удаления изображения/ий
        return new ImageDto(...$imageDto->toArray());
    }

    /**
     * Обновление изображения
     *
     * @param ImageDto $imageDto
     * @return ImageDto
     */
    public function updateImage(ImageDto $imageDto): ImageDto
    {
        // TODO: обновление изображения, т.е. удаление + создание (замена)
        return new ImageDto(...$imageDto->toArray());
    }

    /**
     * Изменение размера картинки
     *
     * @param ImageRequestDTO $request
     * @param string $type
     * @return ImageDto
     */
    public function performResize(ImageRequestDTO $request, string $type): ImageDto
    {
        $sourceImage = Image::read($request->path);
        foreach ($request->dimensions as $dimension) {
            [$width, $height] = $dimension;
            $resize = clone $sourceImage;
            $resize->resize($width, $height);
        }
        // TODO: изменение размера по конкретному типу
        return new ImageDto(...$imageDto->toArray());
    }

    /**
     * Оптимизация изображения инструментом "хз"
     *
     * @param ImageDto $imageDto
     * @return ImageDto
     */
    public function performOptimization(ImageDto $imageDto): ImageDto
    {
        // TODO: оптимизация изображения каким-нибудь инструментом
        return new ImageDto(...$imageDto->toArray());
    }

    /**
     * Конвертация изображения/й в формат webp
     *
     * @param ImageDto $imageDto
     * @return ImageDto
     */
    public function performWebpConversion(ImageDto $imageDto): ImageDto
    {
        // TODO: конвертация с формат webp. Возможно, сразу массивом изображений, а не по одному
        return new ImageDto(...$imageDto->toArray());
    }
}
