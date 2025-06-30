<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class WrongInbParamException extends Exception
{
    public function render(\Illuminate\Http\Request $request): JsonResponse
    {
        $r = ['status' => 400, 'message' => "Неверный тип параметра. " . $this->getMessage()];
        return response()->json($r, 400);
    }
}
