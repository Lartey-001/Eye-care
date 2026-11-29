<?php

namespace Tests\Feature\Workflow;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminBookingActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    public function test_the_booking_page_offers_only_the_actions_allowed_from_its_status(): void
    {
        $pending = Booking::factory()->create();

        $this->actingAs($this->admin)->get(route('admin.bookings.show', $pending))
            ->assertSee('Confirm the request')
            ->assertSee('Propose an alternative')
            ->assertSee('Decline the request')
            ->assertSee('Cancel the booking')
            ->assertDontSee('Mark as completed')
            ->assertDontSee('Schedule: set time, venue and staff');

        $completed = Booking::factory()->withStatus(BookingStatus::Completed)->create();

        $this->actingAs($this->admin)->get(route('admin.bookings.show', $completed))
            ->assertSee('which is final')
            ->assertDontSee('Confirm the request')
            ->assertDontSee('Cancel the booking');
    }

    public function test_the_booking_page_has_unique_field_ids_when_several_action_forms_are_shown(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Confirmed)->create();

        $html = $this->actingAs($this->admin)->get(route('admin.bookings.show', $booking))->assertOk()->getContent();

        preg_match_all('/\sid="([^"]+)"/', $html, $matches);
        $duplicates = array_keys(array_filter(array_count_values($matches[1]), fn (int $count) => $count > 1));
        $this->assertSame([], $duplicates, 'Labels must point to exactly one field.');
        $this->assertStringContainsString('id="propose-starts_at"', $html);
        $this->assertStringContainsString('id="schedule-starts_at"', $html);
    }

    public function test_a_failed_proposal_does_not_refill_the_schedule_form(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Confirmed)->create(['venue' => 'Original hall']);

        $this->actingAs($this->admin)
            ->from(route('admin.bookings.show', $booking))
            ->post(route('admin.bookings.propose', $booking), ['_action' => 'propose', 'venue' => 'Proposed hall', 'starts_at' => '15:00'])
            ->assertSessionHasErrors();

        $html = $this->get(route('admin.bookings.show', $booking))->getContent();
        preg_match('/<input[^>]*id="schedule-venue"[^>]*>/', $html, $scheduleVenue);
        preg_match('/<input[^>]*id="propose-venue"[^>]*>/', $html, $proposeVenue);
        $this->assertStringContainsString('value="Original hall"', $scheduleVenue[0]);
        $this->assertStringContainsString('value="Proposed hall"', $proposeVenue[0]);
    }

    public function test_an_administrator_can_confirm_a_request(): void
    {
        $booking = Booking::factory()->create();
        $date = now()->addWeeks(2)->toDateString();

        $this->actingAs($this->admin)
            ->post(route('admin.bookings.confirm', $booking), ['agreed_date' => $date])
            ->assertRedirect(route('admin.bookings.show', $booking))
            ->assertSessionHas('success');

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame($date, $booking->fresh()->scheduled_date->toDateString());
    }

    public function test_confirmation_requires_a_valid_future_date(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($this->admin)
            ->from(route('admin.bookings.show', $booking))
            ->post(route('admin.bookings.confirm', $booking), ['agreed_date' => now()->subDay()->toDateString()])
            ->assertSessionHasErrors('agreed_date');

        $this->assertSame(BookingStatus::PendingReview, $booking->fresh()->status);
    }

    public function test_an_administrator_can_propose_an_alternative(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.bookings.propose', $booking), [
            'proposed_date' => now()->addMonth()->toDateString(),
            'starts_at' => '09:30',
            'ends_at' => '12:00',
            'venue' => 'Assembly hall',
            'message' => 'Our team is fully booked that week.',
        ])->assertRedirect(route('admin.bookings.show', $booking));

        $this->assertSame(BookingStatus::AwaitingClientResponse, $booking->fresh()->status);
        $this->assertSame('Assembly hall', $booking->alternatives()->sole()->venue);
    }

    public function test_a_proposal_needs_a_message_and_a_sensible_time_range(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($this->admin)->from(route('admin.bookings.show', $booking))->post(route('admin.bookings.propose', $booking), [
            'proposed_date' => now()->addMonth()->toDateString(),
            'starts_at' => '12:00',
            'ends_at' => '09:00',
            'message' => '',
        ])->assertSessionHasErrors(['ends_at', 'message']);

        $this->assertDatabaseCount('booking_alternatives', 0);
    }

    public function test_reasoned_actions_require_a_reason_and_reopen_the_submitted_form(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($this->admin)
            ->from(route('admin.bookings.show', $booking))
            ->post(route('admin.bookings.change', [$booking, 'decline']), ['_action' => 'decline', 'reason' => ''])
            ->assertSessionHasErrors('reason');

        $content = $this->actingAs($this->admin)->get(route('admin.bookings.show', $booking))->getContent();

        // The `open` attribute, not the `open:` style variants in the class list.
        $this->assertMatchesRegularExpression('#id="action-decline"[^>]*\sopen[\s>]#', $content);
        $this->assertDoesNotMatchRegularExpression('#id="action-cancel"[^>]*\sopen[\s>]#', $content);
        $this->assertSame(BookingStatus::PendingReview, $booking->fresh()->status);
    }

    public function test_an_administrator_can_decline_with_a_reason(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.bookings.change', [$booking, 'decline']), ['reason' => 'Outside our service area.'])
            ->assertRedirect(route('admin.bookings.show', $booking));

        $this->assertSame(BookingStatus::Declined, $booking->fresh()->status);

        $this->actingAs($this->admin)->get(route('admin.bookings.show', $booking))->assertSee('Reason: Outside our service area.');
    }

    public function test_postponing_and_cancelling_work_from_scheduled(): void
    {
        $postponed = Booking::factory()->withStatus(BookingStatus::Scheduled)->create();
        $cancelled = Booking::factory()->withStatus(BookingStatus::Scheduled)->create();

        $this->actingAs($this->admin)->post(route('admin.bookings.change', [$postponed, 'postpone']), ['reason' => 'Exams week.']);
        $this->actingAs($this->admin)->post(route('admin.bookings.change', [$cancelled, 'cancel']), ['reason' => 'School closed.']);

        $this->assertSame(BookingStatus::Postponed, $postponed->fresh()->status);
        $this->assertSame(BookingStatus::Cancelled, $cancelled->fresh()->status);
    }

    public function test_completing_and_did_not_proceed_after_the_activity_date(): void
    {
        $done = Booking::factory()->scheduledOn(today()->toDateString())->create();
        $missed = Booking::factory()->scheduledOn(today()->toDateString())->create();

        $this->actingAs($this->admin)->post(route('admin.bookings.complete', $done))->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.bookings.change', [$missed, 'did-not-proceed']), ['reason' => 'Venue locked.'])->assertSessionHas('success');

        $this->assertSame(BookingStatus::Completed, $done->fresh()->status);
        $this->assertSame(BookingStatus::DidNotProceed, $missed->fresh()->status);
    }

    public function test_an_invalid_transition_is_refused_with_a_friendly_message(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Declined)->create();

        $this->actingAs($this->admin)
            ->from(route('admin.bookings.show', $booking))
            ->post(route('admin.bookings.change', [$booking, 'cancel']), ['reason' => 'Trying anyway'])
            ->assertRedirect(route('admin.bookings.show', $booking))
            ->assertSessionHas('error', 'A booking that is Declined cannot be changed to Cancelled.');

        $this->assertSame(BookingStatus::Declined, $booking->fresh()->status);
    }

    public function test_completing_before_the_activity_date_is_refused(): void
    {
        $booking = Booking::factory()->scheduledOn(now()->addWeek()->toDateString())->create();

        $this->actingAs($this->admin)
            ->from(route('admin.bookings.show', $booking))
            ->post(route('admin.bookings.complete', $booking))
            ->assertSessionHas('error');

        $this->assertSame(BookingStatus::Scheduled, $booking->fresh()->status);
    }

    public function test_unknown_actions_do_not_match_a_route(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($this->admin)->post('/admin/bookings/'.$booking->id.'/delete', ['reason' => 'x'])->assertNotFound();
    }

    public function test_unverified_requests_cannot_be_acted_on(): void
    {
        $booking = Booking::factory()->unverified()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.bookings.confirm', $booking), ['agreed_date' => now()->addWeek()->toDateString()])
            ->assertNotFound();
    }

    public function test_clients_cannot_perform_admin_actions(): void
    {
        $client = User::factory()->client()->create();
        $booking = Booking::factory()->forClient($client)->create();

        $this->actingAs($client)->post(route('admin.bookings.confirm', $booking), ['agreed_date' => now()->addWeek()->toDateString()])->assertForbidden();
        $this->actingAs($client)->post(route('admin.bookings.change', [$booking, 'cancel']), ['reason' => 'x'])->assertForbidden();

        $this->assertSame(BookingStatus::PendingReview, $booking->fresh()->status);
    }

    public function test_each_action_checks_its_own_permission(): void
    {
        // Simulates a future split of duties (decision D-05): an administrator without the review permission.
        Role::findByName('admin')->revokePermissionTo('bookings.review');
        $coordinator = User::factory()->adminWithTwoFactor()->create();

        $booking = Booking::factory()->create();

        $this->actingAs($coordinator)->post(route('admin.bookings.confirm', $booking), ['agreed_date' => now()->addWeek()->toDateString()])->assertForbidden();
        $this->actingAs($coordinator)->post(route('admin.bookings.change', [$booking, 'decline']), ['reason' => 'x'])->assertForbidden();
        $this->actingAs($coordinator)->get(route('admin.bookings.show', $booking))->assertOk()->assertDontSee('Confirm the request');

        $this->assertSame(BookingStatus::PendingReview, $booking->fresh()->status);
    }
}
