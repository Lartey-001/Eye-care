<?php

namespace Database\Factories;

use App\Models\Organisation;
use App\Models\OrganisationContact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganisationContact>
 */
class OrganisationContactFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organisation_id' => Organisation::factory(),
            'user_id' => null,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('+233 2# ### ####'),
            'position' => fake()->jobTitle(),
            'is_primary' => false,
        ];
    }

    public function primary(): static
    {
        return $this->state(fn (array $attributes) => ['is_primary' => true]);
    }
}
