<?php

namespace App\Exceptions;

class NotFoundHttpException extends \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
{
    public function __construct(string $message = 'Не найдено', int $code = 404, ?\Throwable $previous = null, array $headers = [])
    {
        parent::__construct($message, $previous, $code, $headers);
    }
}
