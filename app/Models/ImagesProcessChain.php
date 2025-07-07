<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Throwable;

/**
 * Модель цепочки заданий на обработку изображения
 *
 * @property string $id
 * @property string $currentStep
 * @property array $stepData
 * @property string $status
 * @property string $error
 * @property int $createdAt
 * @property int $updatedAt
 */
class ImagesProcessChain extends BaseModel
{
    /** Таблица в БД */
    protected $table = 'images_process_chain';

    /** @var array<int, string> */
    public $guarded = [];

    /**
     * Массив полей с приведением типов
     *
     * @var array<string, string>
     */
    protected $casts = [
        'step_data' => 'json',
    ];

    /**
     * Связь с обрабатываемым изображением
     *
     * @return BelongsTo
     */
    public function image(): BelongsTo
    {
        return $this->belongsTo(ProductsImages::class, 'image_id');
    }

    /**
     * Сохранение данных о текущем задании
     *
     * @throws Throwable
     */
    public function updateStep(string $stepName, array $data, string $status = 'processing'): void
    {
        $stepData = $this->stepData ?? [];
        $stepData[$stepName] = $data;
        $this->updateOrFail([
            'stepData' => $stepData,
            'currentStep' => $stepName,
            'status' => $status,
        ]);
    }

    /**
     * Помечает цепочку как выполненную
     *
     * @return void
     *
     * @throws Throwable
     */
    public function setCompleted(): void
    {
        $this->updateOrFail([
            'status' => 'completed',
            'currentStep' => 'completed',
        ]);
    }

    /**
     * Помечает цепочку как проваленную
     *
     * @param string $failedStep
     * @param string $error
     * @return void
     * @throws Throwable
     */
    public function setFailed(string $failedStep, string $error): void
    {
        $this->updateOrFail([
            'status' => 'failed',
            'currentStep' => $failedStep,
            'error' => $error,
        ]);
    }

    /**
     * Создание цепочки заданий
     *
     * @return ImagesProcessChain
     */
    public static function createProcessingChain(): ImagesProcessChain
    {
        return ImagesProcessChain::create([
            'id' => Str::uuid(),
            'currentStep' => 'start',
            'status' => 'waiting',
        ]);
    }
}
