<?php

namespace App\Http\v1\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class MixedImage implements ValidationRule
{
    /** @var array */
    protected array $allowedMimes;

    /** @var int */
    protected int $maxSizeKb;

    /**
     * @param array $allowedMimes
     * @param int $maxSizeKb
     */
    public function __construct(array $allowedMimes, int $maxSizeKb)
    {
        $this->allowedMimes = $allowedMimes;
        $this->maxSizeKb = $maxSizeKb;
    }

    /**
     * Запуск правила валидации0
     *
     * @param string $attribute
     * @param mixed $value
     * @param Closure $fail
     * @return void
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value instanceof UploadedFile) {
            $validator = Validator::make(
                ['file' => $value],
                ['file' => 'mimes:'.implode(',', $this->allowedMimes).'|max:'.$this->maxSizeKb]
            );

            if ($validator->fails()) {
                $fail($validator->errors());
            }
        } elseif (is_string($value) && Str::startsWith($value, 'data:image')) {
            $decodedData = null;
            if (!preg_match('/^data:image\/(\w+);base64,/', $value, $type)
                || !($decodedData = base64_decode(substr($value, strpos($value, ',') + 1), true))) {
                $fail('Поле :attribute не является допустимым изображением в кодировке base64');
            }

            $mimeType = strtolower($type[1]);
            if (!empty($this->allowedMimes) && !in_array($mimeType, $this->allowedMimes)) {
                $fail('Поле :attribute должно быть файлом в форматах: '.implode(', ', $this->allowedMimes));
            }

            if ((strlen($decodedData) / 1024) > $this->maxSizeKb) {
                $fail("Вес images не должен превышать {$this->maxSizeKb} килобайт");
            }
        } else {
            $fail('Формат не поддерживается');
        }
    }
}
