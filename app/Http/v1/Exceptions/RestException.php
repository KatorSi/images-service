<?php

namespace App\Http\v1\Exceptions;

use App\Http\v1\Responses\WrapResponse;
use Illuminate\Http\JsonResponse;

class RestException extends \App\Exceptions\RestException
{
    /**
     * Переопределение метода render для кастомного ответа
     *
     * @return JsonResponse
     */
    public function render(): JsonResponse
    {
        $wrapper = new WrapResponse(null, false, $this->getCode(), $this->getMessage(), $this);

        return response()->json($wrapper->toArray(), $this->getCode());
    }
}
