<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
class ImageProcessChain extends BaseModel
{
    /** Таблица в БД */
    protected $table = 'images';

    /** @var array<int, string> */
    public $guarded = [];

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
    public function updateStep(string $stepName, array $data): void
    {
        $stepData = $this->stepData ?? [];
        $stepData[$stepName] = $data;
        $this->updateOrFail([
            'stepData' => $stepData,
            'stepName' => $stepName,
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
}
