<?php

namespace App\Traits;

use App\Http\v1\Exceptions\BadRequestException;
use App\Http\v1\Responses\Response;
use Illuminate\Support\Str;

trait CheckUuidTrait
{
    /**
     * Проверка uuid на валидность
     *
     * @param string $uuid
     * @return void
     */
    public function checkUuid(string $uuid): void
    {
        if (!Str::isUuid($uuid)) {
            throw new BadRequestException('Невалидный UUID', Response::HTTP_BAD_REQUEST);
        }
    }
}
