<?php

namespace App\Http\v1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class BaseFormRequest
 * @package App\Http\Requests
 *
 * Базовый класс для FormRequest, подготавливает данные о партнере к валидации.
 */
class BaseFormRequest extends FormRequest
{
    /**
     * Запрещаем переименовывать атрибуты
     * @return string[]
     */
    public function attributes(): array
    {
        return [
            'createdAt' => 'createdAt',
            'updatedAt' => 'updatedAt',
            'deletedAt' => 'deletedAt',
        ];
    }
}
