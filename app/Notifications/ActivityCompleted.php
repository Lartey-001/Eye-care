<?php

namespace App\Notifications;

use App\Services\EmailTemplates;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Thanks the requester after the activity and invites feedback (§4.6 "Activity completed").
 * The feedback link is signed and expires (Q-09), so requesters without an account can use it.
 */
class ActivityCompleted extends BookingMailNotification
{
    public function templateKey(): string
    {
        return 'booking.completed';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Thank you: your screening activity {$this->booking->reference} is complete")
            ->markdown('emails.bookings.completed', [
                'booking' => $this->booking->loadMissing('service'),
                'feedbackUrl' => $this->booking->feedbackUrl(),
                'feedbackDays' => config('eyecare.booking.feedback_link_days'),
            ]);

        return app(EmailTemplates::class)->apply($mail, $this->templateKey(), $this->booking);
    }
}
