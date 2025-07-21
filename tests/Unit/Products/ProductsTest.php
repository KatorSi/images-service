<?php

use App\Http\v1\Controllers\ProductsController;
use App\Http\v1\Requests\ListRequest;
use App\Http\v1\Requests\Products\CreateProductsRequest;
use App\Http\v1\Requests\Products\UpdateProductsRequest;
use App\Http\v1\Responses\Response;
use App\Http\v1\Services\ProductsService;
use App\Models\Products;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Mockery\MockInterface;
use Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

/**
 * Действия, выполняемые перед каждым тестом
 */
beforeEach(function () {
    $this->product = Products::factory()->make([
        'id' => fake()->uuid(),
        'createdAt' => now()->getTimestamp(),
        'updatedAt' => now()->getTimestamp(),
        'deletedAt' => null,
    ]);
});

/**
 * Тест успешного получение постраничного списка товаров
 * Проверка, что контроллер правильно формирует ответ с данными пагинации
 */
test('List', function () {
    $mockPaginator = mockPaginator([$this->product]);
    $mockService = mockService('list', $mockPaginator);

    $response = (new ProductsController($mockService))->list(new ListRequest());

    assertJsonResponse($response, Response::HTTP_OK, [
        'body' => [
            'list' => [$this->product->toArray()],
            'count' => count([$this->product]),
            'perPage' => 100,
            'page' => 1,
            'pages' => 1,
        ],
    ]);
});

/**
 * Тест успешного создание нового товара
 * Проверка, что контроллер возвращает статус 201 и данные созданного товара.
 */
test('Create', function () {
    $request = new CreateProductsRequest($this->product->toArray());
    $mockService = mockService('create', $this->product);

    $response = (new ProductsController($mockService))->create($request);

    assertJsonResponse($response, Response::HTTP_CREATED, [
        'body' => $this->product->toArray(),
    ]);
});

/**
 * Тест успешного получение данных одного конкретного товара по его uuid-идентификатору
 */
test('Get', function () {
    $mockService = mockService('get', $this->product);

    $response = (new ProductsController($mockService))->get($this->product->id);

    assertJsonResponse($response, Response::HTTP_OK, [
        'body' => $this->product->toArray(),
    ]);
});

/**
 * Тест возможности обновления данных существующего товара
 * Проверка, что контроллер возвращает обновленную модель в теле ответа
 */
test('Update', function () {
    $updateData = ['categoryId' => fake()->uuid()];
    $this->product->categoryId = $updateData['categoryId'];
    $request = new UpdateProductsRequest($updateData);

    $mockService = mockService('update', $this->product);

    $response = (new ProductsController($mockService))
        ->update($this->product->id, $request);

    assertJsonResponse($response, Response::HTTP_OK, [
        'body' => $this->product->toArray(),
    ]);
});

/**
 * Тест успешного удаление товара по его uuid-идентификатору
 * Проверка, что контроллер возвращает корректный ответ после операции удаления.
 */
test('Delete', function () {
    $this->product->deletedAt = time();
    $mockService = mockService('delete', $this->product);

    $response = (new ProductsController($mockService))
        ->delete($this->product->id);

    assertJsonResponse($response, Response::HTTP_OK, [
        'body' => $this->product->toArray(),
    ]);
});

/**
 * Мок пагинатора
 *
 * @param array<string, mixed> $items
 * @return MockInterface
 */
function mockPaginator(array $items): MockInterface
{
    return mock(
        LengthAwarePaginator::class,
        fn ($mock) => $mock
            ->shouldReceive([
                'items' => $items,
                'total' => count($items),
                'perPage' => 100,
                'currentPage' => 1,
                'lastPage' => 1,
            ])
    );
}

/**
 * Мок сервиса ProductsService
 *
 * @param string $method
 * @param $returnValue
 * @return ProductsService
 */
function mockService(string $method, $returnValue): ProductsService
{
    return mock(
        ProductsService::class,
        fn ($mock) => $mock
            ->shouldReceive($method)
            ->once()
            ->andReturn($returnValue)
    );
}

/**
 * Проверка ответа на соответствие ожидаемому значению
 *
 * @param Response $response
 * @param int $status
 * @param array<string, mixed> $expected
 * @return void
 *
 * @throws JsonException
 */
function assertJsonResponse(Response $response, int $status, array $expected): void
{
    expect($response)
        ->toBeInstanceOf(Response::class)
        ->getStatusCode()->toBe($status)
        ->getContent()->json()->toMatchArray($expected);
}
