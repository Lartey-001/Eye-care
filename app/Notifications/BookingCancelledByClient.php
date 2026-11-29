<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells administrators that a client cancelled their own booking from the portal.
 */
class BookingCancelledByClient extends BookingMailNotification
{
    public function __construct(Booking $booking, public string $reason)
    {
        parent::__construct($booking);
    }

    public function templateKey(): string
    {
        return 'booking.cancelled_by_client';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking->loadMissing('service');

        return (new MailMessage)
            ->subject("Cancelled by the client: {$booking->reference} ({$booking->displayName()})")
            ->greeting('Booking cancelled by the client')
            ->line("{$booking->contact_name} cancelled request {$booking->reference} ({$booking->service->name}) from the client portal.")
            ->line('Reason given: '.$this->reason)
            ->when($booking->staff()->exists(), fn (MailMessage $mail) => $mail->line('Staff had been assigned to this activity; please let them know.'))
            ->action('Open in the admin portal', route('admin.bookings.show', $booking));
    }
}
