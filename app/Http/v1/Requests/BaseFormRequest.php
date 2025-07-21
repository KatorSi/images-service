<?php

namespace App\Http\v1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class BaseFormRequest
 */
class BaseFormRequest extends FormRequest
{
    /**
     * Запрещаем переименовывать атрибуты
     *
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
