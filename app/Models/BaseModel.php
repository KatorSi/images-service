<?php

namespace App\Models;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * @see BaseModel::scopeNotDeleted()
 *
 * @method static EloquentBuilder|BaseModel notDeleted()
 *
 * @see BaseModel::scopeActive()
 *
 * @method static EloquentBuilder|BaseModel active()
 */
class BaseModel extends Model
{
    use HasUuids;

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
     * @var string
     */
    protected $dateFormat = 'U';

    /**
     * Указывает, нужно ли автоматически обновлять поля 'created_at' и 'updated_at'
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * Текущий сценарий выполнения операции
     *
     * @var string|null
     */
    protected ?string $scenario = null;

    /**
     * Создает новый экземпляр построителя запросов Eloquent для модели.
     * Этот метод переопределен для применения пользовательского построителя
     * запросов, который преобразует имена столбцов из camelCase в snake_case.
     *
     * @param  QueryBuilder  $query  Базовый построитель запросов
     * @return EloquentBuilder Новый построитель запросов Eloquent
     */
    public function newEloquentBuilder($query): EloquentBuilder
    {

        return new class($query) extends EloquentBuilder
        {
            /**
             * Добавляет условие where к запросу.
             * Преобразует имя столбца из camelCase в snake_case перед добавлением условия.
             *
             * @param string|array<int, string>|Expression $column
             * @param string|null $operator
             * @param mixed $value
             * @param string $boolean
             * @return EloquentBuilder
             */
            public function where($column, $operator = null, $value = null, $boolean = 'and'): EloquentBuilder
            {
                if (is_string($column)) {
                    $column = Str::snake($column);
                } elseif (is_array($column)) {
                    $column = array_map(static function ($value) {
                        return is_string($value) ? Str::snake($value) : $value;
                    }, $column);
                }

                return parent::where($column, $operator, $value, $boolean);
            }

            /**
             * Добавляет условие whereIn к запросу.
             * Преобразует имя столбца из camelCase в snake_case перед добавлением условия.
             *
             * @param string|array<int, string>|Expression $column
             * @param mixed $values
             * @param string $boolean
             * @param bool $not
             * @return EloquentBuilder
             */
            public function whereIn($column, $values, $boolean = 'and', $not = false): EloquentBuilder
            {
                if (is_string($column)) {
                    $column = Str::snake($column);
                } elseif (is_array($column)) {
                    $column = array_map(static function ($value) {
                        return is_string($value) ? Str::snake($value) : $value;
                    }, $column);
                }

                return parent::whereIn($column, $values, $boolean, $not);
            }

            /**
             * Добавляет условие whereNotIn к запросу.
             * Преобразует имя столбца из camelCase в snake_case перед добавлением условия.
             *
             * @param string|array<int, string>|Expression $column
             * @param mixed $values
             * @param string $boolean
             * @return EloquentBuilder
             */
            public function whereNotIn($column, $values, $boolean = 'and'): EloquentBuilder
            {
                if (is_string($column)) {
                    $column = Str::snake($column);
                } elseif (is_array($column)) {
                    $column = array_map(static function ($value) {
                        return is_string($value) ? Str::snake($value) : $value;
                    }, $column);
                }

                return parent::whereNotIn($column, $values, $boolean);
            }

            /**
             * Добавляет условие orWhere к запросу.
             * Преобразует имя столбца из camelCase в snake_case перед добавлением условия.
             *
             * @param string|array<int, string>|Expression $column
             * @param string|null $operator
             * @param mixed $value
             * @return EloquentBuilder
             */
            public function orWhere($column, $operator = null, $value = null): EloquentBuilder
            {
                if (is_string($column)) {
                    $column = Str::snake($column);
                } elseif (is_array($column)) {
                    $column = array_map(static function ($value) {
                        return is_string($value) ? Str::snake($value) : $value;
                    }, $column);
                }

                return parent::orWhere($column, $operator, $value);
            }

            /**
             * Добавляет условие whereBetween к запросу.
             * Преобразует имя столбца из camelCase в snake_case перед добавлением условия.
             *
             * @param string|array<int, string>|Expression $column
             * @param array $values
             * @param string $boolean
             * @param bool $not
             * @return EloquentBuilder
             */
            public function whereBetween($column, $values, $boolean = 'and', $not = false): EloquentBuilder
            {
                if (is_string($column)) {
                    $column = Str::snake($column);
                } elseif (is_array($column)) {
                    $column = array_map(static function ($value) {
                        return is_string($value) ? Str::snake($value) : $value;
                    }, $column);
                }

                return parent::whereBetween($column, $values, $boolean, $not);
            }

            /**
             * Добавляет условие whereNull к запросу.
             * Преобразует имя столбца из camelCase в snake_case перед добавлением условия.
             *
             * @param string|array<int, string>|Expression $columns
             * @param string $boolean
             * @param bool $not
             * @return EloquentBuilder
             */
            public function whereNull($columns, $boolean = 'and', $not = false): EloquentBuilder
            {
                if (is_string($columns)) {
                    $columns = Str::snake($columns);
                } elseif (is_array($columns)) {
                    $columns = array_map(static function ($column) {
                        return is_string($column) ? Str::snake($column) : $column;
                    }, $columns);
                }

                return parent::whereNull($columns, $boolean, $not);
            }

            /**
             * Добавляет условие whereNotNull к запросу.
             * Преобразует имя столбца из camelCase в snake_case перед добавлением условия.
             *
             * @param string|array<int, string>|Expression $columns
             * @param string $boolean
             * @return EloquentBuilder
             */
            public function whereNotNull($columns, $boolean = 'and'): EloquentBuilder
            {
                if (is_string($columns)) {
                    $columns = Str::snake($columns);
                } elseif (is_array($columns)) {
                    $columns = array_map(static function ($column) {
                        return is_string($column) ? Str::snake($column) : $column;
                    }, $columns);
                }

                return parent::whereNotNull($columns, $boolean);
            }

            /**
             * Добавляет условие orWhereNull к запросу.
             * Преобразует имя столбца из camelCase в snake_case перед добавлением условия.
             *
             * @param string|array<int, string>|Expression $column
             * @return EloquentBuilder
             */
            public function orWhereNull($column): EloquentBuilder
            {
                if (is_string($column)) {
                    $column = Str::snake($column);
                } elseif (is_array($column)) {
                    $column = array_map(static function ($value) {
                        return is_string($value) ? Str::snake($value) : $value;
                    }, $column);
                }

                return parent::orWhereNull($column);
            }

            /**
             * Добавляет условие orWhereNotNull к запросу.
             * Преобразует имя столбца из camelCase в snake_case перед добавлением условия.
             *
             * @param string|array<int, string>|Expression $column
             * @return EloquentBuilder
             */
            public function orWhereNotNull($column): EloquentBuilder
            {
                if (is_string($column)) {
                    $column = Str::snake($column);
                } elseif (is_array($column)) {
                    $column = array_map(static function ($value) {
                        return is_string($value) ? Str::snake($value) : $value;
                    }, $column);
                }

                return parent::orWhereNotNull($column);
            }

            /**
             * Получает список значений указанного атрибута.
             *
             * Поддерживает преобразование camelCase атрибутов в snake_case для запросов к базе данных.
             *
             * @param  string  $column
             * @param  string|null  $key
             */
            public function pluck($column, $key = null): Collection
            {
                $column = Str::snake($column);

                if (is_null($key)) {
                    return parent::pluck($column);
                }

                $key = Str::snake($key);

                return parent::pluck($column, $key);
            }

            /**
             * Получает столбцы для выборки, преобразуя camelCase в snake_case.
             *
             * @param array<int, string>|string $columns
             * @return Collection
             */
            public function get($columns = ['*']): Collection
            {
                if (is_array($columns)) {
                    $columns = array_map(static function ($column) {
                        return is_string($column) ? Str::snake($column) : $column;
                    }, $columns);
                }

                return parent::get($columns);
            }

            /**
             * Вставляет новые записи или обновляет существующие
             *
             * @param array<int|string, int|string> $values
             * @param $uniqueBy
             * @param $update
             * @return int
             */
            public function upsert(array $values, $uniqueBy, $update = null): int
            {
                foreach ($values as $key => $value) {
                    if (is_array($value)) {
                        $snakeValue = [];
                        foreach ($value as $valKey => $innerValue) {
                            $snakeValue[Str::snake($valKey)] = $innerValue;
                        }
                        $values[$key] = $snakeValue;
                    }
                }

                return parent::upsert($values, $uniqueBy, $update);
            }
        };
    }

    /**
     * Возвращает новый экземпляр построителя запросов для соединения.
     *
     * @return QueryBuilder Новый построитель запросов
     */
    protected function newBaseQueryBuilder(): QueryBuilder
    {
        return new QueryBuilder($this->getConnection());
    }

    /**
     * Преобразуем ключ из snake_case в camelCase перед выводом
     *
     * @param $key
     * @return mixed
     */
    public function getAttribute($key): mixed
    {

        if (method_exists($this, 'get'.Str::studly($key).'Attribute')) {
            return $this->{'get'.Str::studly($key).'Attribute'}($key);
        }

        $snakeKey = Str::snake($key);

        if ($this->relationLoaded($key) || $this->hasRelation($key)) {
            return $this->getRelationValue($key);
        }

        return parent::getAttribute($snakeKey);
    }

    /**
     * Определяет, имеет ли модель определенное отношение (связь).
     *
     * Этот метод проверяет, существует ли метод с указанным именем в модели,
     * и возвращает ли этот метод объект, являющийся экземпляром класса
     * `Illuminate\Database\Eloquent\Relations\Relation` или его подкласса.
     *
     * @param  string  $key  Имя потенциального отношения (связи).
     * @return bool `true`, если отношение (связь) с указанным именем определено в модели,
     *              `false` в противном случае.
     */
    protected function hasRelation(string $key): bool
    {
        return method_exists($this, $key) && is_a($this->$key(), Relation::class);
    }

    /**
     * Преобразуем ключ из camelCase в snake_case перед присваиванием
     *
     * @param string $key
     * @param mixed $value
     * @return mixed
     */
    public function setAttribute($key, $value): mixed
    {
        $snakeKey = Str::snake($key);

        return parent::setAttribute($snakeKey, $value);
    }

    /**
     * Возвращает массив атрибутов модели с ключами в camelCase формате
     *
     * @return array<string, string|int>
     */
    public function getArrayableAttributes(): array
    {
        $attributes = parent::getArrayableAttributes();

        return collect($attributes)->mapWithKeys(function ($value, $key) {
            return [Str::camel($key) => $value];
        })->toArray();
    }

    /**
     * Преобразует атрибуты в camelCase формат.
     *
     * @return array<string, int|string>
     */
    public function attributesToArray(): array
    {
        $attributes = parent::attributesToArray();

        return collect($attributes)
            ->mapWithKeys(function ($value, $key) {
                return [Str::camel($key) => $value];
            })
            ->toArray();
    }

    /**
     * Возвращает список заполняемых атрибутов для модели.
     *
     * Если модель была изменена, возвращает текущий список `fillable`.
     * Если сценарий - удаление, добавляет `deletedAt` в список `fillable`.
     *
     * @return array<int, string>
     */
    public function getFillable(): array
    {
        if ($this->isDirty()) {
            return $this->fillable;
        }

        if ($this->scenario === 'delete') {
            return [...$this->fillable, 'deletedAt'];
        }

        return $this->fillable;
    }

    /**
     * Возвращает текущую временную метку.
     *
     * @return int|Carbon
     */
    public function freshTimestamp(): int|Carbon
    {
        return time();
    }

    /**
     * Преобразует значение из формата DateTime.
     *
     * @param string|null $value
     * @return string
     */
    public function fromDateTime($value): string
    {
        return $value;
    }

    /**
     * Вставка новых записей в базу данных.
     * Преобразует имена столбцов из camelCase в snake_case
     * Генерирует случайный первичный ключ записи
     *
     * @param array<string, int|string> $values Массив массивов с данными для вставки
     * @return bool
     */
    public static function insert(array $values): bool
    {
        $snakeCaseValues = [];

        foreach ($values as $item) {
            $snakeCaseItem = [];

            // Приводим все ключи к snake_case
            foreach ($item as $key => $value) {
                $snakeCaseItem[Str::snake($key)] = $value;
            }

            $snakeCaseValues[] = $snakeCaseItem;
        }

        return static::query()->insert($snakeCaseValues);
    }

    /**
     * Сохраняет модель в базе данных.
     *
     * Преобразует имена атрибутов из camelCase в snake_case перед сохранением.
     * После сохранения восстанавливает исходные имена атрибутов в camelCase.
     *
     * @param  array  $options  Массив опций сохранения.
     * @return bool `true`, если модель была успешно сохранена, `false` в противном случае.
     */
    public function save(array $options = []): bool
    {
        $converted = [];
        foreach ($this->attributes as $key => $value) {
            $converted[Str::snake($key)] = $value;
        }
        $this->attributes = $converted;

        return parent::save($options);
    }

    /**
     * Scope для выборки только не удаленных записей.
     *
     * Этот scope позволяет добавлять условие в запрос Eloquent,
     * чтобы выбирать только те записи, у которых значение deletedAt
     * больше текущего времени (т.е. запись была запланирована на удаление в будущем)
     * или равно null (т.е. запись не была удалена).
     *
     * @param  EloquentBuilder  $query  Экземпляр Eloquent Builder.
     * @param  string|null  $tableName  (Optional) Имя таблицы. Если указано,
     *                                  то к имени столбца будет добавлено имя таблицы.
     * @return EloquentBuilder Возвращает экземпляр Eloquent Builder с добавленным условием.
     *
     * @example
     * ```php
     * // Получить всех не удаленных пользователей
     * $users = User::notDeleted()->get();
     *
     * // Получить не удаленного пользователя с определенным UUID
     * $user = User::query()
     *     ->where('uuid', $uuid)
     *     ->notDeleted()
     *     ->first();
     * ```
     */
    public function scopeNotDeleted(EloquentBuilder $query, ?string $tableName = ''): EloquentBuilder
    {
        return $this->scopeStatus($query, 'deletedAt', $tableName);
    }

    /**
     * Scope для выборки только активных (не заблокированных) записей.
     *
     * @param EloquentBuilder $query
     * @param string|null $tableName
     * @return EloquentBuilder
     */
    public function scopeActive(EloquentBuilder $query, ?string $tableName = ''): EloquentBuilder
    {
        return $this->scopeStatus($query, 'blockedAt', $tableName);
    }

    /**
     * Scope для выборки записей по статусу (удален/заблокирован).
     *
     * @param EloquentBuilder $query
     * @param string $column
     * @param string|null $tableName
     * @return EloquentBuilder
     */
    protected function scopeStatus(EloquentBuilder $query, string $column, ?string $tableName = ''): EloquentBuilder
    {
        if ($tableName) {
            $column = "{$tableName}.{$column}";
        }

        return $query->where(static function (EloquentBuilder $query) use ($column) {
            return $query->where($column, '>', time())
                ->orWhereNull($column);
        });
    }

    /**
     * Сообщение об ошибке отсутствующей модели
     *
     * @return string
     */
    public static function getNotFoundMessage(): string
    {
        return 'Ресурс не найден';
    }
}
