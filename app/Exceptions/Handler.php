<?php

namespace App\Exceptions;

use App\Http\v1\Exceptions\ValidationException;
use App\Http\v1\Responses\WrapResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException as LaravelValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * @param $request
     * @param Throwable $e
     * @return JsonResponse
     */
    public function render($request, Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof ValidationException => $e->render(),
            $e instanceof LaravelValidationException => new ValidationException($e->errors(), 422)->render(),
            $e instanceof ModelNotFoundException || $e->getPrevious() instanceof ModelNotFoundException => $this->wrapResponse(
                404,
                $this->getDefaultMessage(404),
                $e
            ),
            $e instanceof HttpException => $this->wrapResponse(
                $e->getStatusCode(),
                $e->getMessage() ?: $this->getDefaultMessage($e->getStatusCode()),
                $e
            ),
            default => $this->wrapResponse(
                500,
                config('app.debug') ? $e->getMessage() : 'Внутренняя ошибка сервера',
                $e
            )
        };

    }

    /**
     * @param int $code
     * @param string $message
     * @param Throwable $e
     * @return JsonResponse
     */
    private function wrapResponse(int $code, string $message, Throwable $e): JsonResponse
    {
        $result = new WrapResponse(null, false, $code, $message, $e);

        $this->logException($e);

        return response()->json($result->toArray(), $code);
    }

    /**
     * @param int $statusCode
     * @return string
     */
    private function getDefaultMessage(int $statusCode): string
    {
        return match ($statusCode) {
            400 => 'Неверный запрос',
            401 => 'Не авторизован',
            403 => 'Доступ запрещён',
            404 => 'Ресурс не найден',
            409 => 'Конфликт данных',
            422 => 'Ошибка валидации',
            429 => 'Слишком много запросов',
            500 => 'Внутренняя ошибка сервера',
            503 => 'Сервис недоступен',
            default => 'Ошибка сервера',
        };
    }

    /**
     * @param Throwable $e
     * @return void
     */
    private function logException(Throwable $e): void
    {
        Log::error(
            'Global exception Handler',
            [
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
                'trace' => $e->getTraceAsString(),
            ]
        );
    }
}
