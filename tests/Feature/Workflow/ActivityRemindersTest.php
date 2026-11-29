<?php

namespace Tests\Feature\Workflow;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\StaffProfile;
use App\Models\User;
use App\Notifications\ActivityReminder;
use App\Services\BookingWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schedule;
use Tests\TestCase;

class ActivityRemindersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->travelTo('2026-12-01 08:00');
    }

    public function test_reminders_go_to_the_requester_and_active_assigned_staff_once(): void
    {
        $booking = Booking::factory()->scheduledOn('2026-12-02', '10:00', '13:00')->create(['contact_email' => 'yaw@example.com']);
        $active = StaffProfile::factory()->create();
        $inactive = StaffProfile::factory()->inactive()->create();
        $booking->staff()->attach([$active->id, $inactive->id]);

        $this->artisan('bookings:send-reminders')->expectsOutputToContain('Reminders sent for 1 activity.')->assertSuccessful();

        Notification::assertSentOnDemand(ActivityReminder::class, fn ($n, $c, $notifiable) => array_key_first($notifiable->routes['mail']) === 'yaw@example.com');
        Notification::assertSentTo($active, ActivityReminder::class);
        Notification::assertNotSentTo($inactive, ActivityReminder::class);
        $this->assertNotNull($booking->fresh()->reminder_sent_at);

        $this->artisan('bookings:send-reminders')->expectsOutputToContain('Reminders sent for 0 activities.');
        Notification::assertSentTimes(ActivityReminder::class, 2);
    }

    public function test_activities_outside_the_window_or_not_scheduled_are_skipped(): void
    {
        Booking::factory()->scheduledOn('2026-12-05', '10:00', '12:00')->create();
        Booking::factory()->scheduledOn('2026-11-30', '10:00', '12:00')->create();
        Booking::factory()->withStatus(BookingStatus::Confirmed)->create(['scheduled_date' => '2026-12-02', 'starts_at' => '10:00']);
        Booking::factory()->withStatus(BookingStatus::Postponed)->create(['scheduled_date' => '2026-12-02', 'starts_at' => '10:00']);

        $this->artisan('bookings:send-reminders')->expectsOutputToContain('Reminders sent for 0 activities.');

        Notification::assertNothingSent();
    }

    public function test_the_window_is_configurable(): void
    {
        config(['eyecare.booking.reminder_hours_before' => 24]);
        Booking::factory()->scheduledOn('2026-12-02', '10:00', '12:00')->create();
        Booking::factory()->scheduledOn('2026-12-01', '17:00', '18:00')->create();

        $this->artisan('bookings:send-reminders')->expectsOutputToContain('Reminders sent for 1 activity.');
    }

    public function test_rescheduling_resets_the_reminder(): void
    {
        $booking = Booking::factory()->scheduledOn('2026-12-02', '10:00', '12:00')->create();
        $booking->staff()->attach(StaffProfile::factory()->create());
        $this->artisan('bookings:send-reminders');
        $this->assertNotNull($booking->fresh()->reminder_sent_at);

        $admin = User::factory()->adminWithTwoFactor()->create();
        app(BookingWorkflow::class)->schedule($booking->fresh(), $admin, ['starts_at' => '14:00', 'ends_at' => '16:00', 'venue' => 'Hall'], $booking->staff->pluck('id')->all());

        $this->assertNull($booking->fresh()->reminder_sent_at);
    }

    public function test_the_reminder_email_differs_for_staff(): void
    {
        $booking = Booking::factory()->scheduledOn('2026-12-02', '10:00', '12:00')->create(['contact_name' => 'Yaw Boateng', 'contact_phone' => '+233 20 123 4567']);
        $staff = StaffProfile::factory()->create(['name' => 'Nurse Akua']);

        $staffMail = (new ActivityReminder($booking))->toMail($staff)->render();
        $requesterMail = (new ActivityReminder($booking))->toMail($booking->requesterNotifiable())->render();

        $this->assertStringContainsString('Hello Nurse Akua', $staffMail);
        $this->assertStringContainsString('+233 20 123 4567', $staffMail);
        $this->assertStringContainsString('Hello Yaw Boateng', $requesterMail);
        $this->assertStringContainsString('10:00 – 12:00', $requesterMail);
    }

    public function test_the_command_is_scheduled_hourly(): void
    {
        $event = collect(Schedule::events())->first(fn ($event) => str_contains($event->command ?? '', 'bookings:send-reminders'));

        $this->assertNotNull($event);
        $this->assertSame('0 * * * *', $event->expression);
    }
}
