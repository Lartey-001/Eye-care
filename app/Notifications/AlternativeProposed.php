<?php

namespace App\Notifications;

use App\Models\BookingAlternative;
use App\Services\EmailTemplates;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Asks the requester to accept or decline a proposed alternative (§4.6 "Alternative proposed").
 */
class AlternativeProposed extends BookingMailNotification
{
    public function __construct(public BookingAlternative $alternative)
    {
        parent::__construct($alternative->booking);
    }

    public function templateKey(): string
    {
        return 'booking.alternative_proposed';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Please respond: a proposed arrangement for request {$this->booking->reference}")
            ->markdown('emails.bookings.alternative-proposed', [
                'booking' => $this->booking->loadMissing('service'),
                'alternative' => $this->alternative,
                'responseUrl' => $this->alternative->responseUrl(),
                'validForDays' => config('eyecare.booking.alternative_response_days'),
            ]);

        return app(EmailTemplates::class)->apply($mail, $this->templateKey(), $this->booking);
    }
}
