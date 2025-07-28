# Teleapteka Catalog Service

## Для поддержки coding style

Для поддержки единого coding style добавлен [Pint](https://laravel.com/docs/12.x/pint)\
Команда для проверки без внесения изменений: `composer cs:test`\
Команда для автофикса, только изменения (до коммита): `composer cs:dirty`\
Команда для автофикса (всё): `composer cs`

## Для фича-флагов или A/B тестирования

Для фича-флагов или A/B тестирования добавлен [Pennant](https://laravel.com/docs/12.x/pennant)

## Для console команд

Для красивых консольных форм добавлен [Prompts](https://laravel.com/docs/12.x/prompts)

## Для тестирования

Для тестирования добавлен [Pest](https://laravel.com/docs/12.x/testing)\
Команда: `composer test`\
Официальная документация [Pest](https://pestphp.com/docs/writing-tests)

## Для статического анализа кода

Для статического анализа кода добавлен **PHPStan** для laravel\
Команда: `composer phpstan`

## Обработка изображений

Для деплоя необходимо выполнить команды:\
`php artisan make:queue-table` - создание таблиц для очередей\
`php artisan make:queue-batches-table` - создание таблиц для пакетной обработки задач\
`php artisan cache:table` - создание таблицы с кэшем\
`php artisan migrate` - выполнение миграций\
`php artisan storage:link` - для создания ссылки на директорию хранения и изображений в /public

Для работы задач по обработке изображений нужно запустить очереди командой:

`php artisan queue:work --queue "image_resize" &` - очередь задач для создания изображений разных размеров

`php artisan queue:work --queue "image_convert" &` - очередь задач для конвертирования изображений в поддерживаемые форматы

`php artisan queue:work --queue "image_optimization" &` - очередь задач для оптимизации изображений\
Команды необходимо запускать из-под того же пользователя, что и веб-сервер
