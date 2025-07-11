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
use Illuminate\Support\Facades\Log;
use Throwable;

class ImageOptimizationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use TrackChainTrait;

    /** @var array<int, ImageDto> массив с DTO изображений */
    protected array $imagesDto;

    /** @var string Название очереди */
    public string $queueName = 'image_optimization';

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

        $this->updateChainStep('optimization', $this->toArray());

        Log::info('Процесс оптимизации изображений');
        foreach ($this->imagesDto as $imageDto) {
            $forOptimized = collect($imageDto->converted)->flatten()->merge(collect($imageDto->resized)->flatten());
            if (empty($forOptimized)) {
                $forOptimized[] = $imageDto;
            }
            $optimizedDto = [];
            foreach ($forOptimized as $image) {
                $fullPath = $imagePathGenerator->getFullPath($image->path);
                $imageInterface = $imageManipulator->read($fullPath);

                $imageOptimized = $imageManipulator->optimize($imageInterface);

                $isSave = $imageStorage->store(
                    $imageManipulator->getImageString($imageOptimized),
                    $image->path
                );

                if ($isSave) {
                    $optimizedDto[$image->ext][] = new ImageDto(
                        name: $image->name,
                        path: $image->path,
                        typeId: $image->typeId,
                        productId: $image->productId,
                        ext: $image->ext,
                        size: $imageStorage->size($image->path),
                        dimension: $image->dimension,
                    );
                }
            }
            $imageDto->optimized[] = $optimizedDto;
        }

        $this->markChainCompleted();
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
            'queue' => $this->queue,
        ];
    }
}
