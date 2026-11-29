<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Services\EmailTemplates;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Acknowledgement to the requester with the booking reference (§4.6 "Request submitted").
 * For guest requests awaiting verification it also carries the email-verification link.
 */
class BookingRequestReceived extends Notification implements BookingNotification, ShouldQueue
{
    use Queueable;

    public function __construct(
        public Booking $booking,
        public ?string $verificationToken = null,
    ) {
        $this->afterCommit();
    }

    public function booking(): Booking
    {
        return $this->booking;
    }

    public function templateKey(): string
    {
        return 'booking.submitted';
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

        $mail = (new MailMessage)
            ->subject("We have received your screening request {$booking->reference}")
            ->markdown('emails.bookings.request-received', [
                'booking' => $booking,
                'verificationUrl' => $this->verificationToken
                    ? route('booking.verify', ['booking' => $booking->reference, 'token' => $this->verificationToken])
                    : null,
                'expiresInDays' => config('eyecare.booking.guest_verification.expires_after_days'),
                'trackingUrl' => route('tracking.show'),
            ]);

        return app(EmailTemplates::class)->apply($mail, $this->templateKey(), $booking);
    }
}
