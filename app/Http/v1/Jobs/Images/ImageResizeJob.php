<?php

namespace App\Http\v1\Jobs\Images;

use App\Http\v1\Dto\Images\ImageDto;
use App\Http\v1\Enums\ImageSize;
use App\Http\v1\Helpers\ImagePathGenerator;
use App\Http\v1\Services\ImageManipulatorService;
use App\Http\v1\Services\ImageStorageService;
use App\Traits\TrackChainTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ImageResizeJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use TrackChainTrait;

    /** @var array<int, ImageDto> DTO изображения */
    protected array $imagesDto;

    /** @var string Название очереди */
    public string $queueName = 'image_resize';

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
        $this->chainUuid = $chainUuid;
        $this->productId = $productId;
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
        Log::info('Выполнение задания: '.$this->uuid);
        $this->updateChainStep('resize', $this->toArray());
        $processedDto = [];
        Log::info('Процесс генерации разных разрешений');
        foreach ($this->imagesDto as $imageDto) {
            $fullPath = $imagePathGenerator->getFullPath($imageDto->path);
            $imageInterface = $imageManipulator->read($fullPath);
            foreach (ImageSize::getAllDimensions() as $dimension) {
                $resizedImageInterface = $imageManipulator->resize($imageInterface, $dimension[0], $dimension[1]);

                $resizedImagePath = $imagePathGenerator->generatePath(
                    $imageDto->productId,
                    $imageDto->typeId,
                    $imageDto->name,
                    $dimension,
                    $imageDto->ext,
                );
                $isSave = $imageStorage->store(
                    $imageManipulator->getImageString($resizedImageInterface),
                    $resizedImagePath
                );
                if ($isSave) {
                    $imageDto->resized[implode('x', $dimension)] = new ImageDto(
                        name: $imageDto->name,
                        path: $resizedImagePath,
                        typeId: $imageDto->typeId,
                        productId: $imageDto->productId,
                        ext: $imageDto->ext,
                        size: $imageStorage->size($resizedImagePath),
                        dimension: $dimension,
                    );
                }
            }

            $processedDto[] = $imageDto;
        }

        if ($this->chainUuid) {
            ImageConvertToWebpJob::dispatch($processedDto, Str::uuid(), $this->productId, $this->chainUuid);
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
        $this->markChainFailed('resize', $exception->getMessage().'\n'.$exception->getTraceAsString());
        // мб нужна компенсация процесса
    }
}
