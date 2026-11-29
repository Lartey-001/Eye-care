<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(3, true)).' screening';

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'summary' => fake()->sentence(12),
            'description' => fake()->paragraph(),
            'typical_duration_minutes' => fake()->randomElement([60, 120, 180, 240]),
            'max_participants' => fake()->optional()->numberBetween(50, 500),
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 50),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
