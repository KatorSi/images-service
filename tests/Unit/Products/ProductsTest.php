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

beforeEach(function () {
    $this->product = Products::factory()->make([
        'id' => fake()->uuid(),
        'deletedAt' => null
    ]);
});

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
            'pages' => 1
        ]
    ]);
});

test('Create', function () {
    $request = new CreateProductsRequest($this->product->toArray());
    $mockService = mockService('create', $this->product);

    $response = (new ProductsController($mockService))->create($request);

    assertJsonResponse($response, Response::HTTP_CREATED, [
        'body' => $this->product->toArray()
    ]);
});

test('Get', function () {
    $mockService = mockService('get', $this->product);

    $response = (new ProductsController($mockService))->get($this->product->id);

    assertJsonResponse($response, Response::HTTP_OK, [
        'body' => $this->product->toArray()
    ]);
});

test('Update', function () {
    $updateData = ['categoryId' => fake()->uuid()];
    $this->product->categoryId = $updateData['categoryId'];
    $request = new UpdateProductsRequest($updateData);

    $mockService = mockService('update', $this->product);

    $response = (new ProductsController($mockService))
        ->update($this->product->id, $request);

    assertJsonResponse($response, Response::HTTP_OK, [
        'body' => $this->product->toArray()
    ]);
});

test('Delete', function () {
    $this->product->deletedAt = time();
    $mockService = mockService('delete', $this->product);

    $response = (new ProductsController($mockService))
        ->delete($this->product->id);

    assertJsonResponse($response, Response::HTTP_OK, [
        'body' => $this->product->toArray()
    ]);
});


function mockPaginator($items): MockInterface
{
    return mock(LengthAwarePaginator::class, fn ($mock) => $mock
        ->shouldReceive([
            'items' => $items,
            'total' => count($items),
            'perPage' => 100,
            'currentPage' => 1,
            'lastPage' => 1
        ])
    );
}

function mockService(string $method, $returnValue): ProductsService
{
    return mock(ProductsService::class, fn ($mock) => $mock
        ->shouldReceive($method)
        ->once()
        ->andReturn($returnValue)
    );
}

function assertJsonResponse($response, int $status, array $expected): void
{
    expect($response)
        ->toBeInstanceOf(Response::class)
        ->getStatusCode()->toBe($status)
        ->getContent()->json()->toMatchArray($expected);
}
