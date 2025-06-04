<?php

namespace App\Http\v1\Jobs\Images;

use App\Http\v1\Services\ImagesService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class ProcessImageJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /**
     * Идентификатор изображения
     *
     * @var string
     */
    protected string $uuid;

    /**
     * Временный путь изображения
     *
     * @var string
     */
    protected string $tempPath;

    /**
     * Конструктор задания
     *
     * @param string $uuid
     * @param string $tempPath
     */
    public function __construct(string $uuid, string $tempPath)
    {
        $this->uuid = $uuid;
        $this->tempPath = $tempPath;
    }

    public function handle(ImagesService $imagesService): void
    {
        $imagesService->processImage($this->uuid, $this->tempPath);
    }
}
