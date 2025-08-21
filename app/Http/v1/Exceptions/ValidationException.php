<?php

namespace App\Http\v1\Exceptions;

use App\Exceptions\BaseRenderableException;
use Illuminate\Support\MessageBag;
use Throwable;

/**
 * Эксепшн для ошибок валидации.
 * Выбрасывается при неудачной валидации запроса.
 */
class ValidationException extends BaseRenderableException
{
    /** @var array<string, mixed> */
    public array $errors {
        get {
            return $this->errors;
        }
    }

    /**
     * Создает новое исключение валидации.
     *
     * @param  MessageBag|array<string, mixed>  $errors  Ошибки валидации
     * @param  int  $code  код ответа
     * @param  Throwable|null  $previous  Предыдущее исключение
     */
    public function __construct(
        MessageBag|array $errors,
        int $code = 422,
        ?Throwable $previous = null
    ) {
        $this->errors = $errors instanceof MessageBag ? $errors->toArray() : $errors;
        parent::__construct('Ошибка валидации', $code, $previous);
    }

    /**
     * @return array<string, array<string>>
     */
    protected function getResponseBody(): array
    {
        return ['errors' => $this->errors];
    }
}
