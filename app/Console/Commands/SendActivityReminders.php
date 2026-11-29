<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\StaffProfile;
use App\Notifications\ActivityReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Sends the pre-activity reminder (§4.6) to the requester and every active assigned staff member,
 * once per schedule. Runs hourly from the scheduler (routes/console.php).
 */
#[Signature('bookings:send-reminders')]
#[Description('Email reminders for scheduled screening activities starting within the reminder window')]
class SendActivityReminders extends Command
{
    public function handle(): int
    {
        $now = now();
        $windowEnd = $now->copy()->addHours(config('eyecare.booking.reminder_hours_before'));

        $candidates = Booking::query()
            ->withStatus(BookingStatus::Scheduled)
            ->whereNull('reminder_sent_at')
            ->whereNotNull('starts_at')
            ->whereBetween('scheduled_date', [$now->toDateString(), $windowEnd->toDateString()])
            ->with(['service', 'staff'])
            ->get()
            ->filter(fn (Booking $booking) => $booking->startsAtDateTime()->between($now, $windowEnd));

        $sent = 0;

        foreach ($candidates as $booking) {
            // Claim the booking first so overlapping runs never send the same reminder twice.
            $claimed = DB::table('bookings')
                ->where('id', $booking->id)
                ->whereNull('reminder_sent_at')
                ->update(['reminder_sent_at' => $now]);

            if ($claimed === 0) {
                continue;
            }

            $booking->requesterNotifiable()->notify(new ActivityReminder($booking));

            $staff = $booking->staff->filter(fn (StaffProfile $member) => $member->is_active);
            Notification::send($staff, new ActivityReminder($booking));

            $sent++;
        }

        $this->components->info("Reminders sent for {$sent} activit".($sent === 1 ? 'y' : 'ies').'.');

        return self::SUCCESS;
    }
}
