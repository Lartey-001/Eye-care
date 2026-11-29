<?php

namespace Tests\Feature\Workflow;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingAlternative;
use App\Models\BookingStatusHistory;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\User;
use App\Notifications\BookingStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Phase 4 acceptance criterion (§9): "A test request can be taken through every status, with the correct
 * emails sent at each step." Runs end-to-end through HTTP with real (array) mail delivery and the notification log.
 */
class BookingLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([config('services.turnstile.verify_url') => Http::response(['success' => true])]);
        config(['eyecare.booking.guest_verification.enabled' => false]);
        $this->travelTo('2026-12-01 09:00');
        $this->admin = User::factory()->adminWithTwoFactor()->create(['email' => 'admin@clinic.test']);
    }

    /**
     * @return list<string> template keys logged for the booking, in order
     */
    private function emailsLogged(Booking $booking): array
    {
        return $booking->notificationLogs()->orderBy('id')->pluck('template_key')->all();
    }

    private function submitRequest(): Booking
    {
        $this->post(route('booking.store'), [
            'request_type' => 'school',
            'service_id' => Service::factory()->create()->id,
            'preferred_date' => '2026-12-14',
            'location' => 'Accra Academy',
            'estimated_participants' => 250,
            'organisation_name' => 'Accra Academy',
            'contact_name' => 'Mr Owusu',
            'contact_email' => 'owusu@school.test',
            'contact_phone' => '+233 30 222 3333',
            'privacy_accepted' => '1',
            'cf-turnstile-response' => 'token',
        ])->assertRedirect(route('booking.confirmation'));

        return Booking::latest('id')->first();
    }

    public function test_a_request_goes_through_alternative_confirmation_scheduling_and_completion(): void
    {
        $booking = $this->submitRequest();
        $this->assertSame(BookingStatus::PendingReview, $booking->status);
        $this->assertSame(['booking.submitted', 'booking.new_for_review'], $this->emailsLogged($booking));

        // Admin proposes an alternative → Awaiting Client Response, requester asked to respond.
        $this->actingAs($this->admin)->post(route('admin.bookings.propose', $booking), [
            'proposed_date' => '2026-12-16', 'starts_at' => '09:00', 'ends_at' => '13:00', 'venue' => 'School hall', 'message' => 'The 14th is fully booked.',
        ])->assertSessionHas('success');
        $this->assertSame(BookingStatus::AwaitingClientResponse, $booking->fresh()->status);

        // Requester accepts through the signed link → Confirmed; requester and admins told.
        auth()->logout();
        $alternative = BookingAlternative::sole();
        $this->post(URL::temporarySignedRoute('booking.alternative.accept', now()->addDay(), ['alternative' => $alternative]))->assertOk();
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);

        // Admin schedules with staff → Scheduled.
        $staff = StaffProfile::factory()->create(['email' => 'nurse@clinic.test']);
        $this->actingAs($this->admin)->post(route('admin.bookings.schedule', $booking), [
            'starts_at' => '09:00', 'ends_at' => '13:00', 'venue' => 'School hall', 'staff_ids' => [$staff->id],
        ])->assertSessionHas('success');
        $this->assertSame(BookingStatus::Scheduled, $booking->fresh()->status);

        // Reminder 48 hours before.
        $this->travelTo('2026-12-14 10:00');
        $this->artisan('bookings:send-reminders')->assertSuccessful();

        // On the day: completed → thank-you.
        $this->travelTo('2026-12-16 14:00');
        $this->actingAs($this->admin)->post(route('admin.bookings.complete', $booking))->assertSessionHas('success');
        $this->assertSame(BookingStatus::Completed, $booking->fresh()->status);

        $this->assertSame([
            'booking.submitted',
            'booking.new_for_review',
            'booking.alternative_proposed',
            'booking.status_changed.confirmed',
            'booking.alternative_response',
            'booking.status_changed.scheduled',
            'booking.reminder',
            'booking.reminder',
            'booking.completed',
        ], $this->emailsLogged($booking));

        $this->assertSame(
            [null, 'pending_review', 'awaiting_client_response', 'confirmed', 'scheduled'],
            $booking->statusHistories->pluck('from_status')->map(fn ($status) => $status?->value)->all(),
        );
        $this->assertSame(
            ['pending_review', 'awaiting_client_response', 'confirmed', 'scheduled', 'completed'],
            $booking->statusHistories->pluck('to_status')->map(fn ($status) => $status->value)->all(),
        );
        $this->assertDatabaseHas('notification_logs', ['booking_id' => $booking->id, 'template_key' => 'booking.reminder', 'recipient_email' => 'nurse@clinic.test']);
    }

    public function test_declined_alternative_postponement_did_not_proceed_decline_and_cancel_paths(): void
    {
        // Declined alternative → back to Pending Review → Declined.
        $declined = $this->submitRequest();
        $this->actingAs($this->admin)->post(route('admin.bookings.propose', $declined), ['proposed_date' => '2026-12-20', 'message' => 'Alternative']);
        auth()->logout();
        $this->post(URL::temporarySignedRoute('booking.alternative.decline', now()->addDay(), ['alternative' => $declined->alternatives()->sole()]), ['note' => 'No.']);
        $this->assertSame(BookingStatus::PendingReview, $declined->fresh()->status);
        $this->actingAs($this->admin)->post(route('admin.bookings.change', [$declined, 'decline']), ['reason' => 'No team available.']);
        $this->assertSame(BookingStatus::Declined, $declined->fresh()->status);
        $this->assertContains('booking.status_changed.declined', $this->emailsLogged($declined));

        // Confirmed → Postponed → (new proposal accepted) Confirmed → Cancelled.
        $postponed = $this->submitRequest();
        $this->actingAs($this->admin)->post(route('admin.bookings.confirm', $postponed), ['agreed_date' => '2026-12-14']);
        $this->actingAs($this->admin)->post(route('admin.bookings.change', [$postponed, 'postpone']), ['reason' => 'Exams week.']);
        $this->assertSame(BookingStatus::Postponed, $postponed->fresh()->status);
        $this->actingAs($this->admin)->post(route('admin.bookings.propose', $postponed), ['proposed_date' => '2027-01-12', 'message' => 'New date']);
        auth()->logout();
        $this->post(URL::temporarySignedRoute('booking.alternative.accept', now()->addDay(), ['alternative' => $postponed->alternatives()->latest('id')->first()]));
        $this->assertSame(BookingStatus::Confirmed, $postponed->fresh()->status);
        $this->actingAs($this->admin)->post(route('admin.bookings.change', [$postponed, 'cancel']), ['reason' => 'School closed.']);
        $this->assertSame(BookingStatus::Cancelled, $postponed->fresh()->status);
        $this->assertContains('booking.status_changed.postponed', $this->emailsLogged($postponed));
        $this->assertContains('booking.status_changed.cancelled', $this->emailsLogged($postponed));

        // Scheduled → Did Not Proceed.
        $missed = $this->submitRequest();
        $this->actingAs($this->admin)->post(route('admin.bookings.confirm', $missed), ['agreed_date' => '2026-12-03']);
        $this->actingAs($this->admin)->post(route('admin.bookings.schedule', $missed), [
            'starts_at' => '09:00', 'ends_at' => '11:00', 'venue' => 'Hall', 'staff_ids' => [StaffProfile::factory()->create()->id],
        ]);
        $this->travelTo('2026-12-03 15:00');
        $this->actingAs($this->admin)->post(route('admin.bookings.change', [$missed, 'did-not-proceed']), ['reason' => 'Venue locked.']);
        $this->assertSame(BookingStatus::DidNotProceed, $missed->fresh()->status);
        $this->assertContains('booking.status_changed.did_not_proceed', $this->emailsLogged($missed));

        // Together with the main path in the test above (which reaches Completed), all nine statuses are covered.
        $reached = BookingStatusHistory::pluck('to_status')->map(fn ($status) => $status->value)->push('completed')->unique()->sort()->values()->all();
        $this->assertSame(collect(BookingStatus::cases())->map->value->sort()->values()->all(), $reached);
    }

    public function test_requester_emails_contain_the_reason_and_schedule(): void
    {
        Mail::fake();
        $booking = Booking::factory()->scheduledOn('2026-12-10', '09:00', '12:00')->create(['venue' => 'Main hall']);

        $html = (new BookingStatusChanged($booking, BookingStatus::Postponed, 'Heavy rain expected.'))->toMail($booking->requesterNotifiable())->render();

        $this->assertStringContainsString('Your request is now Postponed', $html);
        $this->assertStringContainsString('Heavy rain expected.', $html);
        $this->assertStringContainsString('Thursday 10 December 2026', $html);
        $this->assertStringContainsString('09:00 – 12:00', $html);
        $this->assertStringContainsString('Main hall', $html);
    }
}
