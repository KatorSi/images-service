<?php

namespace App\Http\v1\Jobs\Images;

use App\Http\v1\Dto\Images\ImageDto;
use App\Http\v1\Helpers\ImagePathGenerator;
use App\Http\v1\Services\ImageManipulatorService;
use App\Http\v1\Services\ImageProcessorService;
use App\Http\v1\Services\ImageStorageService;
use App\Traits\TrackChainTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ImageConvertToWebpJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use TrackChainTrait;

    /** @var array<int, ImageDto> массив с DTO изображений */
    protected array $imagesDto;

    /** @var string Название очереди */
    public string $queueName = 'image_convert_to_webp';

    /** @var int Количество попыток */
    protected int $tries = 3;

    /** @var string Идентификатор задания */
    protected string $uuid;

    /** @var string|null Идентификатор цепочки заданий */
    protected ?string $chainUuid;

    /** @var string Идентификатор товара */
    protected string $productId;

    /** @var string Формат конвертации */
    protected string $format = 'webp';

    /**
     * Конструктор задания
     *
     * @param array<int, ImageDto> $imagesDto
     * @param string $uuid
     * @param string $productId
     * @param string|null $chainUuid
     */
    public function __construct(array $imagesDto, string $uuid, string $productId, ?string $chainUuid = null)
    {
        $this->imagesDto = $imagesDto;
        $this->uuid = $uuid;
        $this->productId = $productId;
        $this->chainUuid = $chainUuid;
        $this->queue = $this->queueName;
    }

    /**
     * Выполнение задания
     *
     * @param ImageManipulatorService $imageManipulator
     * @param ImagePathGenerator $imagePathGenerator
     * @param ImageStorageService $imageStorage
     * @return void
     *
     * @throws Throwable
     */
    public function handle(
        ImageManipulatorService $imageManipulator,
        ImagePathGenerator $imagePathGenerator,
        ImageStorageService $imageStorage
    ): void {
        $processedDto = [];
        Log::info('Выполнение задания: '.$this->uuid);
        $this->updateChainStep('convertToWebp', $this->toArray());
        Log::info('Процесс генерации изображений в формат '.$this->format);
        foreach ($this->imagesDto as $imageDto) {
            $imagesToConvert = $imageDto->resized ?: [$imageDto];
            $convertedDto = [];
            foreach ($imagesToConvert as $image) {
                $fullPath = $imagePathGenerator->getFullPath($image->path);
                $imageInterface = $imageManipulator->read($fullPath);
                $imageConvertInterface = $imageManipulator->convertToWebp($imageInterface);

                $convertedImagePath = $imagePathGenerator->changeExtensionPath($image->path, $this->format);

                $isSave = $imageStorage->store(
                    $imageManipulator->getImageString($imageConvertInterface),
                    $convertedImagePath
                );

                if ($isSave) {
                    $convertedDto = new ImageDto(
                        name: $imageDto->name,
                        path: $convertedImagePath,
                        typeId: $imageDto->typeId,
                        productId: $imageDto->productId,
                        ext: $this->format,
                        size: $imageStorage->size($convertedImagePath),
                        dimension: $image->dimension,
                    );
                }
            }
            $imageDto->converted['webp'] = $convertedDto;
            $processedDto[] = $imageDto;
        }
        if ($this->chainUuid) {
            ImageConvertToPngJob::dispatch($processedDto, Str::uuid(), $this->productId, $this->chainUuid);
        }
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
     * @throws Throwable
     */
    public function failed(Throwable $exception): void
    {
        $this->markChainFailed('convertToWebp', $exception->getMessage().'\n'.$exception->getTraceAsString());
        // мб нужна компенсация процесса
    }
}
