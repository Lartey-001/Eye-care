<?php

namespace App\Notifications;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\EmailTemplates;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells the requester that their booking was confirmed, scheduled, postponed, declined, cancelled
 * or did not proceed, with the reason where one was given (§4.6 "Status changed").
 */
class BookingStatusChanged extends BookingMailNotification
{
    public function __construct(
        Booking $booking,
        public BookingStatus $status,
        public ?string $reason = null,
        public bool $detailsUpdated = false,
    ) {
        parent::__construct($booking);
    }

    public function templateKey(): string
    {
        return 'booking.status_changed.'.$this->status->value;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking->loadMissing(['service', 'staff']);

        $subject = $this->detailsUpdated
            ? "Updated details for your screening {$booking->reference}"
            : "Your screening request {$booking->reference} is now {$this->status->label()}";

        $mail = (new MailMessage)
            ->subject($subject)
            ->markdown('emails.bookings.status-changed', [
                'booking' => $booking,
                'status' => $this->status,
                'reason' => $this->reason,
                'detailsUpdated' => $this->detailsUpdated,
                'trackingUrl' => route('tracking.show'),
            ]);

        // "Details updated" emails are a different message, so they always use the standard wording.
        return $this->detailsUpdated ? $mail : app(EmailTemplates::class)->apply($mail, $this->templateKey(), $booking);
    }
}
