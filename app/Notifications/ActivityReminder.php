<?php

namespace App\Notifications;

use App\Models\StaffProfile;
use App\Services\EmailTemplates;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Reminder before a scheduled activity, to the requester and to each assigned staff member (§4.6 "Reminder").
 */
class ActivityReminder extends BookingMailNotification
{
    public function templateKey(): string
    {
        return 'booking.reminder';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking->loadMissing(['service', 'staff']);
        $forStaff = $notifiable instanceof StaffProfile;

        $mail = (new MailMessage)
            ->subject(($forStaff ? 'Assignment reminder' : 'Reminder').": screening on {$booking->scheduled_date->format('l j F')} ({$booking->reference})")
            ->markdown('emails.bookings.reminder', [
                'booking' => $booking,
                'forStaff' => $forStaff,
                'staffName' => $forStaff ? $notifiable->name : null,
            ]);

        // Only the requester's reminder is editable; staff reminders keep the standard wording.
        return $forStaff ? $mail : app(EmailTemplates::class)->apply($mail, $this->templateKey(), $booking);
    }
}
