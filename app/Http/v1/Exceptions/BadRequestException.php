<?php

namespace App\Http\v1\Exceptions;

class BadRequestException extends \App\Exceptions\RestException
{
    public function __construct(string $message, int $code = 400, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
