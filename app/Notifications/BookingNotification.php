<?php

namespace App\Notifications;

use App\Models\Booking;

/**
 * A notification about a booking. Deliveries of these are recorded in notification_logs (§4.4, §4.6).
 */
interface BookingNotification
{
    public function booking(): Booking;

    /**
     * Stable identifier of the message type, e.g. "booking.submitted".
     */
    public function templateKey(): string;
}
