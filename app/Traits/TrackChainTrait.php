<?php

namespace App\Traits;

use App\Models\ImagesProcessChain;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Трейт для взаимодействия заданий с общей цепочкой
 *
 * @property string $chainUuid
 */
trait TrackChainTrait
{
    private ?ImagesProcessChain $imageProcessChain = null;

    /**
     * Возвращает инстанс цепочки заданий
     *
     * @return ImagesProcessChain|null
     */
    public function getChainInstance(): ?ImagesProcessChain
    {
        if (!$this->checkChainUuid()) {
            return null;
        }

        if ($this->imageProcessChain === null) {
            $this->imageProcessChain = ImagesProcessChain::query()->findOrFail($this->chainUuid);
        }
        return $this->imageProcessChain;
    }

    /**
     * Проверяет наличие uuid цепочки заданий
     *
     * @return bool
     */
    private function checkChainUuid(): bool
    {
        return property_exists($this, 'chainUuid') && !empty($this->chainUuid) && is_string($this->chainUuid);
    }

    /**
     * Обновление текущего состояния цепочки заданий
     *
     * @param string $step
     * @param array $stepData
     * @return void
     * @throws Throwable
     */
    protected function updateChainStep(string $step, array $stepData): void
    {
        $chain = $this->getChainInstance();
        if ($chain) {
            Log::info('Обновление цепочки заданий: '.$this->chainUuid);
            $chain->updateStep($step, $stepData);
        }
    }

    /**
     * Помечает цепочку заданий как успешно завершенную
     *
     * @return void
     * @throws Throwable
     */
    protected function markChainCompleted(): void
    {
        if ($this->chainUuid) {
            Log::info('Цепочка успешно завершена: '.$this->chainUuid);
            $chain = ImagesProcessChain::query()->findOrFail($this->chainUuid);
            $chain->setCompleted();
        }
    }

    /**
     * Помечает цепочку заданий, как завершенную с ошибкой
     *
     * @param string $failedStep
     * @param string $error
     * @return void
     * @throws Throwable
     */
    protected function markChainFailed(string $failedStep, string $error): void
    {
        if ($this->chainUuid) {
            Log::info('Цепочка завершена с ошибкой: '.$this->chainUuid);
            $chain = ImagesProcessChain::query()->findOrFail($this->chainUuid);
            $chain->setFailed($failedStep, $error);
        }
    }
}
