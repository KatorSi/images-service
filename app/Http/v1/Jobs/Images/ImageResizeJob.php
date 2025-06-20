<?php

namespace App\Http\v1\Jobs\Images;

use App\Http\v1\Dto\Images\ImageDto;
use App\Http\v1\Services\ImageProcessorService;
use App\Models\ImageProcessChain;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

class ImageResizeJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /** @var ImageDto DTO изображения */
    protected ImageDto $imageDto;

    /** @var string Название очереди */
    public $queue = 'image_resize';

    /** @var int Количество попыток */
    protected int $tries = 3;

    /** @var string Идентификатор задания */
    protected string $uuid;

    /** @var string Идентификатор цепочки заданий */
    protected string $chainUuid;

    /**
     * Конструктор задания
     *
     * @param ImageDto $imageDto
     * @param string $uuid
     * @param string $chainUuid
     */
    public function __construct(ImageDto $imageDto, string $uuid, string $chainUuid)
    {
        $this->imageDto = $imageDto;
        $this->uuid = $uuid;
        $this->chainUuid = $chainUuid;
    }

    /**
     * Выполнение задания
     *
     * @param ImageProcessorService $imageProcessorService
     * @return void
     * @throws Throwable
     */
    public function handle(ImageProcessorService $imageProcessorService): void
    {
        Log::info('Выполнение задания: '.$this->uuid);
        Log::info('Процесс генерации разных разрешений картинки: '.$this->imageDto->productId);
        $imageDto = $imageProcessorService->performResize($this->imageDto);

        foreach ($imageDto->resized as $dimension => $image) {
            Log::info('Сохранение изображений после изменения размеров');
            $resizedImageData = [...$imageDto->toArray(), 'dimension' => $dimension];
            $imageProcessorService->saveImage()
            $imageProcessorService->saveImageToDatabase($resizedImageData);
            // создаем новые задания для изображений

        }

        Log::info('Обновление цепочки заданий: '.$this->chainUuid);
        $chain = ImageProcessChain::query()->findOrFail($this->chainUuid);
        $chain->updateStep('resize', $this->toArray());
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
            'product_id' => $this->imageDto->productId,
            'chain_id' => $this->chainUuid,
            'queue' => $this->queue,
        ];
    }
}
