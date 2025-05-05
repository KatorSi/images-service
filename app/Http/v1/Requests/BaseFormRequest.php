<?php

namespace App\Http\v1\Requests;

use App\Services\Auth\Dto\ApplicationDto;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Class BaseFormRequest
 * @package App\Http\Requests
 *
 * Базовый класс для FormRequest, подготавливает данные о партнере к валидации.
 *
 * @property-read ApplicationDto $authPartner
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
            'cardPrefix' => 'cardPrefix',
            'createdAt' => 'createdAt',
            'updatedAt' => 'updatedAt',
            'deletedAt' => 'deletedAt',
            'blockedAt' => 'blockedAt',
            'cardNumberFirst' => 'cardNumberFirst',
            'cardNumberLast' => 'cardNumberLast',
        ];
    }
}
