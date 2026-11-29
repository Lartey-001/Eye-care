<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Base for queued booking emails: sent only after the surrounding database transaction commits,
 * and recorded in notification_logs (via BookingNotification).
 */
abstract class BookingMailNotification extends Notification implements BookingNotification, ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking)
    {
        $this->afterCommit();
    }

    public function booking(): Booking
    {
        return $this->booking;
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }
}
