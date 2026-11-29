<?php

namespace Database\Factories;

use App\Enums\DeliveryStatus;
use App\Models\Booking;
use App\Models\NotificationLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationLog>
 */
class NotificationLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'template_key' => 'booking.submitted',
            'channel' => 'mail',
            'recipient_email' => fake()->safeEmail(),
            'subject' => fake()->sentence(5),
            'status' => DeliveryStatus::Sent,
            'error' => null,
            'sent_at' => now(),
        ];
    }
}
