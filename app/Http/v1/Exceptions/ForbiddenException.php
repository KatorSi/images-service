<?php

namespace App\Http\v1\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Class ForbiddenException
 * Исключение для обработки ошибок, связанных с отсутствием прав (HTTP 403).
 * @package App\Exceptions
 */
class ForbiddenException extends \App\Exceptions\RestException
{
    /**
     * @var int HTTP статус код ошибки.
     */
    protected $code;

    /**
     * Конструктор ForbiddenException
     * @param string $message Сообщение об ошибке.
     * @param int $code HTTP статус код (по умолчанию 403).
     */
    public function __construct(string $message = "Нет прав на выполнение операции", int $code = 403, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);

    }

    /**
     * Переопределение метода render для кастомного ответа.
     * @return \Illuminate\Http\JsonResponse
     */
    public function render(): JsonResponse
    {
        return response()->json(
            [
                'success' => false,
                'code' => $this->getCode(),
                'message' => $this->getMessage(),
            ],
            $this->getCode()
        );
    }
}
