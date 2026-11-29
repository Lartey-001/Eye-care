<?php

namespace Database\Factories;

use App\Enums\OrganisationType;
use App\Models\Organisation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organisation>
 */
class OrganisationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'type' => fake()->randomElement(OrganisationType::cases()),
            'email' => fake()->companyEmail(),
            'phone' => fake()->numerify('+233 3# ### ####'),
            'address' => fake()->streetAddress(),
            'town_city' => fake()->city(),
            'region' => fake()->randomElement(['Greater Accra', 'Ashanti', 'Central', 'Eastern', 'Northern', 'Volta', 'Western']),
        ];
    }

    public function ofType(OrganisationType $type): static
    {
        return $this->state(fn (array $attributes) => ['type' => $type]);
    }
}
