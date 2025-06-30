<?php

namespace App\Http\v1\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Throwable;

/**
 * Основной класс ответа для rest api
 */
class Response extends JsonResponse
{
    /**
     * @template T
     * @var class-string
     */
    protected string $wrapper = WrapResponse::class;

    public function __construct(
        ?JsonResource $data = null,
        bool $success = true,
        int $status = 200,
        string $message = '',
        array $headers = []
    ) {
        try {
            /** @var WrapResponse $result */
            $result = new $this->wrapper($data, $success, $status, $message);
            $result->body = $this->getResourceData($data);
            parent::__construct($result, $status, $headers, 0, true);
        } catch (Throwable $e) {

            $data = [
                'success' => false,
                'code' => $e->getCode(),
                'message' => $e->getMessage(),
            ];

            parent::__construct($data, $e->getCode(), $headers);
        }
    }

    /**
     * Задает класс для обвертки (WrapResponse::class)
     * @param string $wrapResponse
     * @return void
     */
    public function setWrapper(string $wrapResponse): void
    {
        $this->wrapper = $wrapResponse;
    }

    /**
     * @param JsonResource|null $data
     * @return mixed
     */
    protected function getResourceData(?JsonResource $data): mixed
    {
        return match (strtolower(gettype($data?->resource ?? null))) {
            'array' => $data->jsonSerialize(),
            'object' => $data,
            'null', 'unknown type' => null,
            default => $data->resource,
        };
    }
}
