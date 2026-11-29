<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Notification;

/**
 * In-portal message for the client who owns a booking (§4.3 "Notifications or messages relating to
 * booking progress"). Stored in the `notifications` table; the email goes separately to the requester.
 */
class BookingUpdate extends Notification
{
    public function __construct(
        public Booking $booking,
        public string $title,
        public string $message,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{booking_id: int, reference: string, title: string, message: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->getKey(),
            'reference' => $this->booking->reference,
            'title' => $this->title,
            'message' => $this->message,
        ];
    }
}
