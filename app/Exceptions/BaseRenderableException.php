<?php

namespace App\Exceptions;

use App\Http\v1\Responses\WrapResponse;
use Exception;
use Illuminate\Http\JsonResponse;

abstract class BaseRenderableException extends Exception
{
    public function render(): JsonResponse
    {
        $body = $this->getResponseBody();
        $wrapper = new WrapResponse($body, false, $this->getCode(), $this->getMessage(), $this);
        return response()->json($wrapper->toArray(), $this->getCode());
    }

    protected function getResponseBody(): mixed
    {
        return null;
    }
}
