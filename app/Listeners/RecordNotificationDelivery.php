<?php

namespace App\Listeners;

use App\Enums\DeliveryStatus;
use App\Models\NotificationLog;
use App\Notifications\BookingNotification;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Str;
use Throwable;

/**
 * Records every booking email that was sent or failed in notification_logs,
 * so administrators can see what was sent (§4.4 "Notifications").
 */
class RecordNotificationDelivery
{
    public function handle(NotificationSent|NotificationFailed $event): void
    {
        if (! $event->notification instanceof BookingNotification || $event->channel !== 'mail') {
            return;
        }

        $failed = $event instanceof NotificationFailed;
        $error = $failed ? data_get($event->data, 'exception') : null;

        NotificationLog::create([
            'booking_id' => $event->notification->booking()->getKey(),
            'template_key' => $event->notification->templateKey(),
            'channel' => $event->channel,
            'recipient_email' => $this->recipientEmail($event->notifiable),
            'subject' => Str::limit((string) $event->notification->toMail($event->notifiable)->subject, 197),
            'status' => $failed ? DeliveryStatus::Failed : DeliveryStatus::Sent,
            'error' => $error instanceof Throwable ? Str::limit($error->getMessage(), 1000) : null,
            'sent_at' => $failed ? null : now(),
        ]);
    }

    /**
     * Works for users and on-demand (AnonymousNotifiable) recipients; routes may be "email" or [email => name].
     */
    private function recipientEmail(object $notifiable): string
    {
        $route = method_exists($notifiable, 'routeNotificationFor') ? $notifiable->routeNotificationFor('mail') : null;

        if (is_array($route)) {
            $route = array_key_first($route);
        }

        return (string) ($route ?: 'unknown');
    }
}
