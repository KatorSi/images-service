<?php

namespace App\Http\v1\Jobs\Images;

use App\Http\v1\Dto\Images\ImageDto;
use App\Http\v1\Helpers\ImagePathGenerator;
use App\Http\v1\Services\ImageManipulatorService;
use App\Http\v1\Services\ImageStorageService;
use Illuminate\Support\Facades\Log;
use Throwable;

class ImageOptimizationJob extends BaseImageJob
{
    /** @var string Название очереди */
    public string $queueName = 'image_optimization';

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
        parent::__construct($imagesDto, $uuid, $productId);

        $this->queue = $this->queueName;
    }

    /**
     * Выполнение задания
     *
     * @param ImageManipulatorService $imageManipulator
     * @param ImageStorageService $imageStorage
     * @param ImagePathGenerator $imagePathGenerator
     * @return void
     *
     * @throws Throwable
     */
    public function handle(
        ImageManipulatorService $imageManipulator,
        ImageStorageService $imageStorage,
        ImagePathGenerator $imagePathGenerator
    ): void {
        parent::handle($imageManipulator, $imageStorage, $imagePathGenerator);

        Log::info('Выполнение задания: '.$this->uuid);
        $this->updateChainStep('optimization', $this->toArray());

        Log::info('Процесс оптимизации изображений');
        foreach ($this->imagesDto as $imageDto) {
            $forOptimized = collect($imageDto->converted)->flatten()->merge(collect($imageDto->resized)->flatten());
            // dd($imageDto->converted);
            if (empty($forOptimized)) {
                $forOptimized[] = $imageDto;
            }
            $optimizedDto = [];
            foreach ($forOptimized as $image) {
                $imageInterface = $this->getImageInterface($image->path);
                $imageOptimized = $this->optimize($imageInterface);

                $isSave = $this->storeImage($image->path, $imageOptimized);
                if ($isSave) {
                    $optimizedDto[$image->ext][] = new ImageDto(
                        name: $image->name,
                        path: $image->path,
                        typeId: $image->typeId,
                        productId: $image->productId,
                        ext: $image->ext,
                        size: $this->size($image->path),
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
