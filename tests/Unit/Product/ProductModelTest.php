<?php

use App\Http\v1\Exceptions\BadRequestException;
use App\Models\Products;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

beforeEach(function () {
    $this->product = Products::factory()->make([
        'id' => fake()->uuid(),
        'name' => 'Test Product',
        'dosage' => '200 мг',
        'isPrescription' => true,
    ]);
    // Создание мок модели
    $this->productMockModel = Mockery::mock(Products::class);

    // Установить ожидания на мок модели
    $this->productMockModel->shouldReceive('find')
        ->with(1)
        ->andReturn($this->product);

    $this->productMockModel->shouldReceive('where')
        ->with('name', 'Test Product')
        ->andReturn($this->product);

    $this->productMockModel->shouldReceive('notDeleted')
        ->andReturn(true);

    $this->productMockModel->shouldReceive('exists')
        ->andReturn(true);

    $this->productMockModel->shouldReceive('delete')
        ->andReturn(true);
});

test('Находит продукт по id', function () {
    $product = $this->productMockModel->find(1);

    expect($product)->not->toBeNull();
});

test('Находит продукт по имени', function () {
    $product = $this->productMockModel->where('name', 'Test Product');

    expect($product->name)->toBe('Test Product')
        ->and($this->productMockModel->notDeleted())->toBeTrue()
        ->and($this->productMockModel->exists())->toBeTrue();

    $this->assertEquals('Test Product', $product->name);
});

test('Сохраняет продукт из массива данных', function () {
    $this->productMockModel->shouldReceive('setRawAttributes')
        ->andReturn($this->product);

    $this->productMockModel->shouldReceive('saveOrFail')
        ->andReturn(true);

    $productArray = $this->productMockModel->find(1)->toArray();

    $product = $this->productMockModel->setRawAttributes($productArray);
    expect($product)->toBeInstanceOf(Products::class)
        ->and($product->name)->toBe('Test Product')
        ->and($product->dosage)->toBe('200 мг')
        ->and($product->isPrescription)->toBeTrue();

    $product = $this->productMockModel->saveOrFail();
    expect($product)->toBeTrue();
});

test('Товар не найден', function () {
    $errorMessage = 'Товар не найден';

    // Создание мок экземпляра модели продукта
    $productMock = Mockery::mock(Products::class);

    // Настроить мок исключение ModelNotFoundException при вызове метода find()
    $productMock->shouldReceive('find')
        ->with(1)
        ->andThrow(new ModelNotFoundException($errorMessage));

    try {
        $product = $productMock->find(1);
    } catch (ModelNotFoundException $exception) {
        // Проверка исключения и текста ошибки
        expect($exception)->toBeInstanceOf(ModelNotFoundException::class)
            ->and($exception->getMessage())->toBe($errorMessage);
    }

    Mockery::close();
});

test('Такой товар уже существует', function () {
    $errorMessage = 'Такой товар уже существует';

    // Создание мок экземпляра модели продукта
    $productMock = Mockery::mock(Products::class);

    // Настроить мок исключение BadRequestException при вызове метода exists()
    $productMock->shouldReceive('exists')
        ->andReturn(true)
        ->andThrow(new BadRequestException($errorMessage, 409));

    try {
        $productExists = $productMock->exists();
    } catch (BadRequestException $exception) {
        // Проверка исключения и текста и статуса ошибки
        expect($exception)->toBeInstanceOf(BadRequestException::class)
            ->and($exception->getMessage())->toBe($errorMessage)
            ->and($exception->getCode())->toBe(409);
    }

    Mockery::close();
});

test('Для продукта требуется название и дозировка', function () {
    Products::factory()->make([
        'name' => null,
        'dosage' => null,
    ])->saveOrFail();
})->throws(QueryException::class);

test('Обновление продукта', function () {
    // Настроить мок обновления при вызове метода update()
    $this->productMockModel->shouldReceive('update')
        ->with([
            'name' => 'Updated Product',
            'dosage' => '100 мг',
            'isPrescription' => false,
        ])
        ->andReturn(true);

    $result = $this->productMockModel->update([
        'name' => 'Updated Product',
        'dosage' => '100 мг',
        'isPrescription' => false,
    ]);

    expect($result)->toBeTrue();

    Mockery::close();
});

test('Проверка данных после обновления продукта', function () {
    // Создание мок экземпляра из модели продукта
    $productMock = Mockery::mock($this->productMockModel->find(1));

    $productUpdate = Products::factory()->make([
        'id' => fake()->uuid(),
        'name' => 'Updated Product',
        'dosage' => '100 мг',
        'isPrescription' => false,
    ]);
    // Настроить мок получения данных после обновления
    $productMock->shouldReceive('find')
        ->with(1)
        ->andReturn($productUpdate);

    $product = $productMock->find(1);

    expect($product->name)->toBe('Updated Product')
        ->and($product->dosage)->toBe('100 мг')
        ->and($product->isPrescription)->toBeFalse();

    Mockery::close();
});

test('Продукт может быть удален', function () {
    $result = $this->productMockModel->delete();

    expect($result)->toBeTrue();

    Mockery::close();
});

test('Не обновляет продукт с пустым именем', function () {
    $this->product->name = null;

    $result = $this->product->save();

    expect($result)->toBeFalse();
})->throws(QueryException::class);

test('Возвращает null для несуществующего id', function () {
    $notFound = Products::find('00000000-0000-0000-0000-85523e898000');

    expect($notFound)->toBeNull();
});

test('Ошибка при передаче некорректного UUID', function () {
    $notFound = Products::find(1);

    expect($notFound)->toBeNull();
})->throws(QueryException::class);

test('all users are returned', function () {
    $products = collect([
        new Products([
            'id' => fake()->uuid(),
            'name' => 'Test Product',
        ]),
        new Products([
            'id' => fake()->uuid(),
            'name' => 'Test Product 2',
        ]),
    ]);
    $this->productMockModel->shouldReceive('all')
        ->andReturn($products);

    $result = $this->productMockModel->all();

    expect($result)->toBeInstanceOf(\Illuminate\Support\Collection::class)
        ->and($result->count())->toBe(2)
        ->and($result->first()->name)->toBe('Test Product')
        ->and($result->last()->name)->toBe('Test Product 2');
});

afterEach(function () {
    Mockery::close();
});
