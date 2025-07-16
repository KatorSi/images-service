<?php

namespace App\Http\v1\Jobs\Images;

use App\Http\v1\Dto\Images\ImageDto;
use App\Http\v1\Helpers\ImagePathGenerator;
use App\Http\v1\Services\ImageManipulatorService;
use App\Http\v1\Services\ImageStorageService;
use App\Traits\TrackChainTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Intervention\Image\Interfaces\ImageInterface;
use PHPUnit\Event\Code\Throwable;

abstract class BaseImageJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use TrackChainTrait;

    /** @var array<int, ImageDto> DTO изображения */
    protected array $imagesDto;

    /** @var int Количество попыток */
    protected int $tries = 3;

    /** @var string Идентификатор задания */
    protected string $uuid;

    /** @var string|null Идентификатор цепочки заданий */
    protected ?string $chainUuid;

    /** @var string Название очереди */
    public string $queueName;

    /** @var string Идентификатор товара */
    protected string $productId;

    /** @var ImagePathGenerator Сервис для работы с путями */
    protected ImagePathGenerator $imagePathGenerator;

    /** @var ImageManipulatorService Сервис для обработки изображений */
    protected ImageManipulatorService $imageManipulator;

    /** @var ImageStorageService Сервис для работы с хранилищем изображений */
    protected ImageStorageService $imageStorage;

    /**
     * @param array<int, ImageDto> $imagesDto
     * @param string $uuid
     * @param string $productId
     * @param string|null $chainUuid
     */
    public function __construct(
        array $imagesDto,
        string $uuid,
        string $productId,
        ?string $chainUuid = null
    ) {
        $this->imagesDto = $imagesDto;
        $this->uuid = $uuid;
        $this->chainUuid = $chainUuid;
        $this->productId = $productId;
    }

    /**
     * Выполнение задания
     * Присвоение не в конструкторе из-за невозможности сериализовать `finfo`
     * Что ломает DI
     *
     * @param ImageManipulatorService $imageManipulator
     * @param ImageStorageService $imageStorage
     * @param ImagePathGenerator $imagePathGenerator
     * @return void
     */
    public function handle(
        ImageManipulatorService $imageManipulator,
        ImageStorageService $imageStorage,
        ImagePathGenerator $imagePathGenerator
    ): void {
        $this->imageManipulator = $imageManipulator;
        $this->imageStorage = $imageStorage;
        $this->imagePathGenerator = $imagePathGenerator;
    }

    /**
     * Возвращает изображение из пути
     *
     * @param string $path
     * @return ImageInterface
     */
    protected function getImageInterface(string $path): ImageInterface
    {
        $fullPath = $this->imagePathGenerator->getFullPath($path);
        return $this->imageManipulator->read($fullPath);
    }

    /**
     * Сохранение изображения на диск
     *
     * @param string $path
     * @param ImageInterface $image
     * @return bool
     */
    protected function storeImage(string $path, ImageInterface $image): bool
    {
        return $this->imageStorage->store(
            $this->imageManipulator->getImageString($image),
            $path
        );
    }

    /**
     * Изменение разрешения изображения
     *
     * @param ImageInterface $image
     * @param int $width
     * @param int $height
     * @return ImageInterface
     */
    public function resize(ImageInterface $image, int $width, int $height): ImageInterface
    {
        return $this->imageManipulator->resize($image, $width, $height);
    }

    /**
     * Конвертация в png
     *
     * @param ImageInterface $image
     * @return ImageInterface
     */
    protected function convertToPng(ImageInterface $image): ImageInterface
    {
        return $this->imageManipulator->convertToPng($image);
    }

    /**
     * Конвертация в webp
     *
     * @param ImageInterface $image
     * @return ImageInterface
     */
    protected function convertToWebp(ImageInterface $image): ImageInterface
    {
        return $this->imageManipulator->convertToWebp($image);
    }

    /**
     * Конвертация в jpg
     *
     * @param ImageInterface $image
     * @return ImageInterface
     */
    public function convertToJpg(ImageInterface $image): ImageInterface
    {
        return $this->imageManipulator->convertToJpg($image);
    }

    public function convertTo(ImageInterface $image, string $format): ImageInterface
    {
        return match ($format) {
            'png' => $this->convertToPng($image),
            'webp' => $this->convertToWebp($image),
            default => $this->convertToJpg($image),
        };
    }

    /**
     * Оптимизация изображения
     *
     * @param ImageInterface $image
     * @return ImageInterface
     */
    public function optimize(ImageInterface $image): ImageInterface
    {
        return $this->imageManipulator->optimize($image);
    }

    /**
     * Возвращает вес изображения
     *
     * @param string $path
     * @return int
     */
    public function size(string $path): int
    {
        return $this->imageStorage->size($path);
    }

    /**
     * Изменение пути согласно формату
     *
     * @param string $path
     * @param string $format
     * @return string
     */
    protected function changeExtensionPath(string $path, string $format): string
    {
        return $this->imagePathGenerator->changeExtensionPath($path, $format);
    }

    /**
     * Изменение пути согласно разрешению
     *
     * @param string $path
     * @param array $oldDim
     * @param array $newDim
     * @return string
     */
    protected function changeDimensionPath(string $path, array $oldDim, array $newDim): string
    {
        return $this->imagePathGenerator->changeDimensionPath($path, $oldDim, $newDim);
    }

    /**
     * Данные задания в массиве
     *
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'productId' => $this->productId,
            'chainId' => $this->chainUuid,
            'queueName' => $this->queueName,
        ];
    }

    /**
     * Обработка ошибочного завершения задания
     *
     * @param Throwable $exception
     * @return void
     *
     * @throws \Throwable
     */
    /*public function failed(Throwable $exception): void
    {
        $this->markChainFailed($this->queueName, $exception->message());

        // TODO: добавить компенсацию процесса в дочерние классы или сюда
    }*/
}
