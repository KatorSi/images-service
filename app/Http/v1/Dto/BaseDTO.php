<?php

namespace App\Http\v1\Dto;

/**
 * Базовый класс для DTO
 *
 * @phpstan-consistent-constructor
 */
abstract class BaseDTO
{
    /**
     * Конструктор базового DTO
     *
     * @param array<int|string, mixed> $data
     */
    abstract public function __construct(array $data);

    /**
     * Возвращает экземпляр дочернего класса
     *
     * @param array<int, mixed> $data
     * @return static
     */
    public static function instance(array $data): static
    {
        return new static($data);
    }
}
