<?php

namespace App\Http\v1\Exceptions;

use Illuminate\Http\JsonResponse;

class BadRequestException extends \App\Exceptions\RestException
{
    public function __construct(string $message, int $code = 400, ?\Throwable $previous = null)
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
