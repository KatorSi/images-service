<?php

namespace App\Http\v1\Jobs\Images;

use App\Http\v1\Requests\Images\CreateImagesRequest;
use App\Http\v1\Services\ImagesService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class ProcessImageJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /**
     * Данные для создания изображений
     *
     * @var array<int, mixed>
     */
    protected array $data;

    /**
     * Название очереди для задачи
     *
     * @var string
     */
    public $queue;

    /**
     * Количество попыток выполнения задачи
     *
     * @var int
     */
    protected int $tries = 3;

    /**
     * Уникальный идентификатор задачи
     *
     * @var string
     */
    protected string $uuid;

    /**
     * Конструктор задания
     *
     * @param array<string, mixed> $data
     * @param string $uuid
     */
    public function __construct(array $data, string $uuid)
    {
        $this->uuid = $uuid;
        $this->data = $data;
        $this->queue = $data['queue'];
    }

    public function handle(ImagesService $imagesService): void
    {
        Log::info('Processing images for product: '.$this->data['productId']);
        try {
            $imagesService->processImage($this->data);
        } catch (\Throwable $e) {
            $this->fail($e->getMessage());
            Log::error('Ошибка создания изображений - '.$this->data['productId'].$e->getMessage());
        }
    }
}
