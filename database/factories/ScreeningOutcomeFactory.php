<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ScreeningOutcome;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScreeningOutcome>
 */
class ScreeningOutcomeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $screened = fake()->numberBetween(20, 400);

        return [
            'booking_id' => Booking::factory()->withStatus(BookingStatus::Completed),
            'people_screened' => $screened,
            'referrals_made' => fake()->numberBetween(0, (int) floor($screened * 0.2)),
            'notes' => null,
            'recorded_by' => null,
        ];
    }
}
