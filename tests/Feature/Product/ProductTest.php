<?php

use App\Http\v1\Responses\Response;
use App\Models\Products;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\post;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->product = Products::factory()->make([
        'id' => fake()->uuid(),
        'name' => 'Test Product',
        'dosage' => '200 мг',
        'createdAt' => now()->getTimestamp(),
        'updatedAt' => now()->getTimestamp(),
        'deletedAt' => null,
    ]);
});

test('Создание продукта', function () {
    $response = post(route('products.create'), $this->product->toArray());

    $id = $response->json('body.id');

    $response->assertStatus(Response::HTTP_CREATED);
    assertDatabaseHas('products', ['id' => $id]);
});

test('Сбой при создании продукта с неверными данными', function () {
    $invalidData = $this->product->toArray();
    unset($invalidData['manufacturer']);

    $response = post(route('products.create'), $invalidData);

    $response->assertSessionHasErrors('manufacturer');
});

test('Не обновляет продукт с пустым именем', function () {
    $response = $this->patch(route('products.update', $this->product), [
        'name' => '',
        'dosage' => '100 мг',
        'isPrescription' => false,
    ]);

    $response->assertSessionHasErrors('name');
});

test('Не обновляет продукт с слишком длинным именем', function () {
    $longName = str_repeat('a', 256);

    $response = $this->patch(route('products.update', $this->product), [
        'name' => $longName,
        'dosage' => '100 мг',
        'isPrescription' => false,
    ]);

    $response->assertSessionHasErrors('name');
});

test('не обновляет продукт с пустой дозировкой', function () {
    $response = $this->patch(route('products.update', $this->product), [
        'name' => 'Valid Name',
        'dosage' => '',
        'isPrescription' => false,
    ]);

    $response->assertSessionHasErrors('dosage');
});
