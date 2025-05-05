<?php

namespace App\Http\v1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Запрос списка партнеров
 *
 * @property int $page
 */
class ListRequest extends FormRequest
{
    /**
     * @return void
     */
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing([
            'page' => 1,
        ]);
    }

    /**
     * @return string[]
     */
    public function rules(): array
    {
        return [
            'page' => 'integer|min:1',
        ];
    }

    /**
     * @return string[]
     */
    public function attributes(): array
    {
        return [
            'page',
        ];
    }
}
