<?php

namespace App\Http\v1\Requests\Images;

use Illuminate\Http\UploadedFile;
use OpenApi\Attributes as OA;

/**
 * Запрос на обновление изображений
 *
 * @property int $typeId
 * @property array<int, UploadedFile|string> $images
 */
#[OA\Schema(
    title: 'UpdateByImageTypeRequest',
    xml: new OA\Xml(name: 'UpdateByImageTypeRequest')
)]
class UpdateImageByTypeRequest extends UpdateImageRequest
{
    /**
     * Подготовка к валидации
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        if ($this->hasFile('images')) {
            $this->merge(['images' => $this->file('images')]);
        }
    }

    /**
     * Правила валидации
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        if ((int) $this->route('typeId') === 2) {
            $rules['images'][] = 'max:1';
        }

        return $rules;
    }
}
