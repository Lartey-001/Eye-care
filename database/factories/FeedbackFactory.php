<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Feedback;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Feedback>
 */
class FeedbackFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory()->withStatus(BookingStatus::Completed),
            'user_id' => null,
            'rating' => fake()->numberBetween(3, 5),
            'comments' => fake()->optional()->sentence(14),
        ];
    }
}
