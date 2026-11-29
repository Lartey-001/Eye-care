<?php

namespace Database\Factories;

use App\Models\NotificationTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationTemplate>
 */
class NotificationTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => 'booking.'.fake()->unique()->slug(2),
            'name' => fake()->sentence(3),
            'subject' => 'Your request {{ reference }}',
            'body' => "Hello {{ contact_name }},\n\n".fake()->paragraph(),
            'is_active' => true,
        ];
    }
}
