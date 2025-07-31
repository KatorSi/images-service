<?php

namespace App\Exceptions;

use App\Http\v1\Responses\WrapResponse;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\ErrorHandler\Error\FatalError;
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
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register(): void
    {
        $this->renderable(function (Throwable $e, Request $request) {
            $message = null;
            $status = $e->getCode();

            if (isset($e->status) && $e->status === 422) {
                $status = 400;
            }

            if ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                $status = 404;
            }

            if ($e->getPrevious() instanceof ModelNotFoundException) {
                /** @var ModelNotFoundException $previous */
                $previous = $e->getPrevious();
                $message = $previous->getModel()::getNotFoundMessage();
            }

            $result = new WrapResponse(
                null,
                false,
                $e->getCode() ?: $status,
                $message ?? $e->getMessage(),
                $e
            );

            if ($e instanceof \ErrorException || $e instanceof FatalError) {
                if ($this instanceof ShouldQueue && method_exists($this, 'fail')) {

                    $this->fail($e);

                    return;
                }
            }

            Log::error(
                'Global exception Handler',
                ['message' => $e->getMessage(),
                    'line' => $e->getLine(),
                    'file' => $e->getFile(),
                    'trace' => $e->getTraceAsString(),
                ]
            );

            return response()->json($result->toArray(), $status);
        });

        $this->renderable(function (RestException $e, $request) {
            $result = new WrapResponse(
                null,
                false,
                $e->getCode(),
                $e->getMessage(),
                $e
            );

            return response()->json($result->toArray(), 409);
        });
    }
}
