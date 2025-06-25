<?php

namespace App\Http\v1\Jobs\Images;

use App\Http\v1\Dto\Images\ImageDto;
use App\Http\v1\Services\ImageProcessorService;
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
    }

    /**
     * Выполнение задания
     *
     * @param ImageProcessorService $imageProcessorService
     * @return void
     *
     * @throws Throwable
     */
    public function handle(ImageProcessorService $imageProcessorService): void
    {
        $processedDto = [];
        Log::info('Выполнение задания: '.$this->uuid);
        $this->updateChainStep('convertToWebp', $this->toArray());
        Log::info('Процесс генерации изображений в формат webp');
        foreach ($this->imagesDto as $imageDto) {
            $imagesToConvert = $imageDto->resized ?: [$imageDto];
            foreach ($imagesToConvert as $image) {
                $convertedDto = $imageProcessorService->convertToWebp($imageDto);
                Log::info('Сохранение изображения после изменения формата');
                $resizedImagePath = $imageProcessorService->generateImagePath(
                    $image->productId,
                    $image->typeId,
                    $image->name,
                    $image->dimension,
                    'webp'
                );
                $imageDto->converted['webp'][] = $imageProcessorService->saveImageToFilesystem(
                    $imageProcessorService->getImageString($convertedDto->converted['webp']),
                    $resizedImagePath
                );
            }


            $resizedDto = $imageProcessorService->convertToWebp($imageDto);
            Log::info('Сохранение изображений после изменения формата');
            foreach ($resizedDto->converted as $image) {
                $resizedImagePath = $imageProcessorService->generateImagePath(
                    $resizedDto->productId,
                    $resizedDto->typeId,
                    $resizedDto->name,
                    $resizedDto->dimension,
                    $resizedDto->ext
                );
                $imageDto->converted['webp'][] = $imageProcessorService->saveImageToFilesystem(
                    $imageProcessorService->getImageString($image),
                    $resizedImagePath
                );
            }
            $processedDto[] = $imageDto;
        }
        ImageConvertToPngJob::dispatch($processedDto, Str::uuid(), $this->productId, $this->chainUuid);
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
            'product_id' => $this->productId,
            'chain_id' => $this->chainUuid,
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
