<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BaseModel extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Указывает, должны ли атрибуты модели быть в snake_case.
     *
     * @var bool
     */
    public static $snakeAttributes = false;

    /**
     * Формат хранения дат в модели.
     * 'U' (Unix timestamp)
     *
     * @var string $dateFormat
     */
    protected $dateFormat = 'U';

    /**
     * Указывает, нужно ли автоматически обновлять поля 'created_at' и 'updated_at'
     *
     * @var bool $timestamps
     */
    public $timestamps = true;

    /**
     * Указывает первичный ключ таблицы
     *
     * @var string $primaryKey
     */
    protected $primaryKey = 'uuid';

    /**
     * Указывает, инкрементное ли поле первичного ключа
     *
     * @var bool $incrementing
     */
    public $incrementing = false;

    /**
     * Указывает тип поля первичного ключа
     *
     * @var string $keyType
     */
    protected $keyType = 'string';
}
