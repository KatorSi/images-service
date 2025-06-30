<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class DBResultException extends Exception
{
    public function render(\Illuminate\Http\Request $request): JsonResponse
    {
        $r = ['status' => 409, 'message' => "Ошибка обработки результата запроса. " . $this->getMessage()];
        return response()->json($r, 409);
    }
}
