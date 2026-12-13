<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => fake()->randomElement(['Studio', 'Everyday', 'Classic', 'Field', 'Essential'])
                .' '.fake()->randomElement(['Lamp', 'Notebook', 'Tote', 'Mug', 'Bottle', 'Planter']),
            'description' => fake()->sentence(12),
            'price_cents' => fake()->numberBetween(500, 25000),
            'stock' => fake()->numberBetween(0, 150),
        ];
    }
}
