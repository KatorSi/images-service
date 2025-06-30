<?php

namespace App\Exceptions;

class RestException extends \RuntimeException
{
    public function __construct(string $message = "В запросе конфликт", int $code = 409, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
