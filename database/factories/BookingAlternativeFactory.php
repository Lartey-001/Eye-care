<?php

namespace Database\Factories;

use App\Enums\AlternativeStatus;
use App\Models\Booking;
use App\Models\BookingAlternative;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingAlternative>
 */
class BookingAlternativeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'proposed_by' => User::factory()->admin(),
            'proposed_date' => fake()->dateTimeBetween('+1 week', '+2 months'),
            'starts_at' => '09:00',
            'ends_at' => '12:00',
            'venue' => fake()->streetAddress(),
            'message' => fake()->sentence(),
            'status' => AlternativeStatus::Pending,
            'responded_at' => null,
            'response_note' => null,
        ];
    }
}
