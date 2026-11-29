<?php

namespace Database\Factories;

use App\Models\ClientProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClientProfile>
 */
class ClientProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->client(),
            'phone' => fake()->numerify('+233 2# ### ####'),
            'town_city' => fake()->city(),
            'region' => fake()->randomElement(['Greater Accra', 'Ashanti', 'Central', 'Eastern', 'Northern', 'Volta', 'Western']),
        ];
    }
}
