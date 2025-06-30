<?php

namespace Database\Factories;

use App\Models\Products;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Products>
 */
class ProductsFactory extends Factory
{
    /**
     * Модель
     *
     * @var class-string<Products>
     */
    protected $model = Products::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'categoryId' => fake()->uuid(),
            'activeIngredient' => fake()->uuid(),
            'dosage' => fake()->text(10),
            'manufacturer' => fake()->uuid(),
            'country' => fake()->uuid(),
            'primaryPacking' => fake()->uuid(),
            'releaseForm' => fake()->uuid(),
            'isPrescription' => fake()->boolean(),
            'createdAt' => now(),
            'updatedAt' => now(),
            'deletedAt' => null,
        ];
    }
}
