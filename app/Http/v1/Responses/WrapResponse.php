<?php

namespace App\Http\v1\Responses;

use Throwable;
use OpenApi\Attributes as OA;

/**
 * Обвертка над ответом.
 * Стандартизация вывода для rest api
 */
#[OA\Schema(
    title: 'Wrapper Response',
    description: 'Стандартный враппер',
    xml: new OA\Xml(name: 'WrapResponse')
)]
class WrapResponse
{
    /**
     * Результат обработки запроса
     * @var bool
     */
    #[OA\Property(
        property: 'success',
        description: 'Результат обработки запроса',
        type: 'boolean',
        default: true,
    )]
    public bool $success = false;

    /**
     * Код ответа приложения
     * @var int|string
     */
    #[OA\Property(
        property: 'code',
        description: 'Код ответа приложения',
        type: 'int',
        default: 200,
    )]
    public int|string $code;

    /**
     * Сообщение об ошибке
     * @var string
     */
    #[OA\Property(
        property: 'message',
        description: 'Сообщение',
        type: 'string',
        default: '',
    )]
    public string $message;

    /**
     * Тело ответа
     * @var mixed
     */
    #[OA\Property(
        property: 'body',
        description: 'Тело ответа',
        type: 'object',
    )]
    public mixed $body;

    /**
     * При наличии ошибки, путь до файла и номер строки
     * @var string|null
     */
    //todo придумать вариант, как вывести в случае, если используется тестовая площадка
    //    #[OA\Property(
    //        property: 'file',
    //        nullable: true,
    //    )]
    protected ?string $file = null;

    /**
     * При наличии ошибки, путь до stack-trace
     * @var array|null
     */
    //todo придумать вариант, как вывести в случае, если используется тестовая площадка
    // #[OA\Property(
    //    property: 'stack',
    //    schema: 'mixedList',
    //    items: new OA\Items(
    //        oneOf: [
    //            new OA\Property(
    //                type: 'string',
    //                nullable: true,
    //            ),
    //            new OA\Property(
    //                type: 'array',
    //                items: new OA\Items(type: 'string'),
    //            ),
    //        ],
    //    ),
    // )]
    protected ?array $stack = null;

    /**
     * @param mixed $body
     * @param bool $success
     * @param int|string $code
     * @param string $message
     * @param Throwable|null $exception
     */
    public function __construct(
        mixed $body,
        bool $success = true,
        int|string $code = 200,
        string $message = '',
        ?Throwable $exception = null
    ) {
        $this->success = $success;
        $this->message = $message;
        $this->code = $code;

        if (env('APP_ENV') !== 'prod' && $exception) {
            $this->setFile($exception);
            $this->setTrace($exception);
        } else if ($success){
            $this->body = $body;
        }
    }

    /**
     * @return string
     */
    public function __toString(): string
    {
        return $this->toJson();
    }

    /**
     * @return array
     */
    public function toArray(): array
    {
        $result = get_object_vars($this);
        if (env('APP_ENV') === 'prod' || env('APP_ENV') === 'testing') {
            unset($result['file']);
            unset($result['stack']);
            if (!$this->success) {
                unset($result['body']);
            }
        }
        return $result;
    }

    /**
     * @return string
     */
    public function toJson(): string
    {
        return json_encode($this->toArray());
    }

    /**
     * @param Throwable $e
     * @return void
     */
    public function setFile(Throwable $e)
    {
        $this->file = "{$e->getFile()} at line {$e->getLine()}";
    }

    /**
     * @param Throwable $e
     * @return void
     */
    public function setTrace(Throwable $e)
    {
        $this->stack = $e->getTrace();
    }
}
