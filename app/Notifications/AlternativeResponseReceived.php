<?php

namespace App\Notifications;

use App\Enums\AlternativeStatus;
use App\Models\BookingAlternative;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells administrators that a requester accepted or declined a proposed alternative.
 */
class AlternativeResponseReceived extends BookingMailNotification
{
    public function __construct(public BookingAlternative $alternative)
    {
        parent::__construct($alternative->booking);
    }

    public function templateKey(): string
    {
        return 'booking.alternative_response';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $accepted = $this->alternative->status === AlternativeStatus::Accepted;

        return (new MailMessage)
            ->subject(($accepted ? 'Alternative accepted' : 'Alternative declined').": {$this->booking->reference} ({$this->booking->displayName()})")
            ->markdown('emails.bookings.alternative-response', [
                'booking' => $this->booking,
                'alternative' => $this->alternative,
                'accepted' => $accepted,
                'adminUrl' => route('admin.bookings.show', $this->booking),
            ]);
    }
}
