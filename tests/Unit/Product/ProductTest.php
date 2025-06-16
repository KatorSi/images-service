<?php

use App\Models\Products;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class)->in(__DIR__);
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->product = Products::factory()->create([
        'name' => 'Test Product',
        'dosage' => '200 мг',
        'isPrescription' => true,
    ]);
});

test('Models can be instantiated', function () {
    expect($this->product->id)->not->toBeNull();

    $this->assertModelExists($this->product);
    $this->assertDatabaseCount('products', 1); // if enabled RefreshDatabase

    $this->product->delete();

    $this->assertModelMissing($this->product);
    $this->assertDatabaseEmpty('products'); // if enabled RefreshDatabase
});

test('Product can be created', function () {
    $product = Products::factory()->create();
    $this->assertDatabaseHas('products', ['name' => $product->name]);
});

test('Product has a name attribute', function () {
    $product = Products::factory()->make(['name' => 'Test Product']);
    $this->assertEquals('Test Product', $product->name);
});

test('Для продукта требуется название и дозировка', function () {
    Products::factory()->make([
        'name' => null,
        'dosage' => null,
    ])->save();

})->throws(QueryException::class);

test('Продукт может быть создан', function () {
    $product = new Products([
        'name' => 'Test Product',
        'dosage' => '200 мг',
        'isPrescription' => true,
    ]);

    expect($product)->toBeInstanceOf(Products::class)
        ->and($product->name)->toBe('Test Product')
        ->and($product->dosage)->toBe('200 мг')
        ->and($product->isPrescription)->toBeTrue();
});

test('Продукт может быть обновлен', function () {
    $this->product->update([
        'name' => 'Updated Product',
        'dosage' => '100 мг',
        'isPrescription' => false,
    ]);

    expect($this->product->name)->toBe('Updated Product')
        ->and($this->product->dosage)->toBe('100 мг')
        ->and($this->product->isPrescription)->toBeFalse();
});

test('Продукт может быть удален', function () {
    $product = new Products([
        'name' => 'Test Product',
        'dosage' => '100 мг',
        'isPrescription' => false,
    ]);

    $product->delete();

    expect($product->exists)->toBeFalse();
});

test('Не обновляет продукт с пустым именем', function () {
    $this->product->name = null;

    $result = $this->product->save();

    expect($result)->toBeFalse();
})->throws(QueryException::class);

test('Находит продукт по id', function () {
    $product = Products::find($this->product->id);

    expect($product)->not->toBeNull()
        ->and($product->name)->toBe('Test Product');
});

test('Возвращает null для несуществующего id', function () {
    $notFound = Products::find('1e860b4a-4920-4852-a6da-85523e8989a4');

    expect($notFound)->toBeNull();
});

test('Может получить продукт по условию', function () {
    $found = Products::where('name', 'Test Product')->first();

    expect($found)->not->toBeNull()
        ->and($found->isPrescription)->toBeTrue();
});
