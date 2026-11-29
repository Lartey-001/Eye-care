<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Alerts administrators that a (verified) request is waiting for review (§4.6 "New request received").
 */
class NewBookingRequestForReview extends Notification implements BookingNotification, ShouldQueue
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

    public function templateKey(): string
    {
        return 'booking.new_for_review';
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking->loadMissing('service');

        return (new MailMessage)
            ->subject("New screening request {$booking->reference}: {$booking->displayName()}")
            ->markdown('emails.bookings.new-request', [
                'booking' => $booking,
                'adminUrl' => route('admin.bookings.show', $booking),
            ]);
    }
}
