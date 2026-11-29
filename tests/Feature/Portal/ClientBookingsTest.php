<?php

namespace Tests\Feature\Portal;

use App\Enums\ActorType;
use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingTransition;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingCancelledByClient;
use App\Notifications\BookingStatusChanged;
use App\Services\BookingWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ClientBookingsTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->travelTo('2026-12-01 09:00');
        $this->client = User::factory()->client()->create();
        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    public function test_clients_see_only_their_own_bookings(): void
    {
        $mine = Booking::factory()->forClient($this->client)->create(['reference' => 'EC-2026-0001']);
        $theirs = Booking::factory()->forClient(User::factory()->client()->create())->create(['reference' => 'EC-2026-0002']);
        Booking::factory()->create(['reference' => 'EC-2026-0003']);

        $this->actingAs($this->client)->get(route('client.bookings.index'))
            ->assertOk()->assertSee('EC-2026-0001')->assertDontSee('EC-2026-0002')->assertDontSee('EC-2026-0003');

        $this->actingAs($this->client)->get(route('client.bookings.show', $mine))->assertOk()->assertSee('EC-2026-0001');
        $this->actingAs($this->client)->get(route('client.bookings.show', $theirs))->assertForbidden();
    }

    public function test_the_detail_page_shows_progress_and_agreed_arrangements(): void
    {
        $booking = Booking::factory()->forClient($this->client)->scheduledOn('2026-12-20', '09:00', '12:00')->create(['venue' => 'School hall']);
        $booking->statusHistories()->create(['to_status' => BookingStatus::PendingReview, 'actor_type' => ActorType::Client]);

        $this->actingAs($this->client)->get(route('client.bookings.show', $booking))
            ->assertSee('Agreed arrangements')->assertSee('09:00 – 12:00')->assertSee('School hall')->assertSee('Request received.');
    }

    public function test_a_client_can_accept_a_proposal_in_the_portal(): void
    {
        $booking = Booking::factory()->forClient($this->client)->create();
        app(BookingWorkflow::class)->proposeAlternative($booking, $this->admin, ['proposed_date' => '2026-12-18', 'message' => 'Alternative']);

        $this->actingAs($this->client)->get(route('client.bookings.show', $booking))->assertSee('We have proposed an alternative');
        $this->actingAs($this->client)->post(route('client.bookings.accept', $booking))->assertRedirect(route('client.bookings.show', $booking))->assertSessionHas('success');

        $history = $booking->statusHistories()->reorder('id', 'desc')->first();
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame(ActorType::Client, $history->actor_type);
        $this->assertSame($this->client->id, $history->changed_by);
    }

    public function test_a_client_can_decline_a_proposal_with_a_comment(): void
    {
        $booking = Booking::factory()->forClient($this->client)->create();
        $alternative = app(BookingWorkflow::class)->proposeAlternative($booking, $this->admin, ['proposed_date' => '2026-12-18', 'message' => 'Alternative']);

        $this->actingAs($this->client)->post(route('client.bookings.decline', $booking), ['note' => 'Weekdays only.']);

        $this->assertSame(BookingStatus::PendingReview, $booking->fresh()->status);
        $this->assertSame('Weekdays only.', $alternative->fresh()->response_note);
    }

    public function test_clients_cannot_answer_proposals_on_other_bookings_or_when_none_is_pending(): void
    {
        $other = Booking::factory()->forClient(User::factory()->client()->create())->create();
        app(BookingWorkflow::class)->proposeAlternative($other, $this->admin, ['proposed_date' => '2026-12-18', 'message' => 'Alt']);
        $own = Booking::factory()->forClient($this->client)->create();

        $this->actingAs($this->client)->post(route('client.bookings.accept', $other))->assertForbidden();
        $this->actingAs($this->client)->post(route('client.bookings.accept', $own))->assertForbidden();

        $this->assertSame(BookingStatus::AwaitingClientResponse, $other->fresh()->status);
    }

    public function test_a_client_can_cancel_with_a_reason_and_administrators_are_told(): void
    {
        $booking = Booking::factory()->forClient($this->client)->scheduledOn('2026-12-10', '09:00', '12:00')->create();

        $this->actingAs($this->client)->post(route('client.bookings.cancel', $booking), ['reason' => 'School closed for exams.'])
            ->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame(BookingStatus::Cancelled, $booking->status);
        $this->assertSame(ActorType::Client, $booking->statusHistories()->reorder('id', 'desc')->first()->actor_type);
        Notification::assertSentTo($this->admin, BookingCancelledByClient::class, fn ($n) => $n->reason === 'School closed for exams.');
        Notification::assertSentOnDemand(BookingStatusChanged::class, fn ($n) => $n->status === BookingStatus::Cancelled);
    }

    public function test_cancelling_needs_a_reason(): void
    {
        $booking = Booking::factory()->forClient($this->client)->create();

        $this->actingAs($this->client)->from(route('client.bookings.show', $booking))
            ->post(route('client.bookings.cancel', $booking), ['reason' => ''])->assertSessionHasErrors('reason');

        $this->assertSame(BookingStatus::PendingReview, $booking->fresh()->status);
    }

    public function test_cancelling_online_closes_48_hours_before_the_activity(): void
    {
        $booking = Booking::factory()->forClient($this->client)->scheduledOn('2026-12-03', '10:00', '12:00')->create();

        $this->travelTo('2026-12-01 09:59');
        $this->assertTrue($booking->fresh()->clientCanCancel());
        $this->actingAs($this->client)->get(route('client.bookings.show', $booking))->assertSee('You can cancel online until Tuesday 1 December 2026, 10:00');

        $this->travelTo('2026-12-01 10:00');
        $this->actingAs($this->client)->get(route('client.bookings.show', $booking))
            ->assertSee('can no longer be cancelled online')->assertDontSee('Confirm cancellation');
        $this->actingAs($this->client)->post(route('client.bookings.cancel', $booking), ['reason' => 'Too late'])->assertForbidden();

        $this->assertSame(BookingStatus::Scheduled, $booking->fresh()->status);
    }

    public function test_the_cancellation_window_is_configurable(): void
    {
        config(['eyecare.booking.client_cancellation_hours' => 24]);
        $booking = Booking::factory()->forClient($this->client)->scheduledOn('2026-12-02', '10:00', '12:00')->create();

        $this->travelTo('2026-12-01 09:00');
        $this->assertTrue($booking->fresh()->clientCanCancel());
    }

    public function test_requests_without_an_agreed_date_can_always_be_cancelled_and_final_ones_never(): void
    {
        $this->assertTrue(Booking::factory()->forClient($this->client)->create()->clientCanCancel());
        $this->assertTrue(Booking::factory()->forClient($this->client)->withStatus(BookingStatus::Postponed)->create()->clientCanCancel());
        $this->assertFalse(Booking::factory()->forClient($this->client)->withStatus(BookingStatus::Completed)->create()->clientCanCancel());
        $this->assertFalse(Booking::factory()->forClient($this->client)->withStatus(BookingStatus::Declined)->create()->clientCanCancel());
    }

    public function test_clients_cannot_cancel_bookings_they_do_not_own(): void
    {
        $other = Booking::factory()->forClient(User::factory()->client()->create())->create();
        $guest = Booking::factory()->create(['contact_email' => $this->client->email]);

        $this->actingAs($this->client)->post(route('client.bookings.cancel', $other), ['reason' => 'x x x'])->assertForbidden();
        $this->actingAs($this->client)->post(route('client.bookings.cancel', $guest), ['reason' => 'x x x'])->assertForbidden();

        $this->assertSame(BookingStatus::PendingReview, $other->fresh()->status);
        $this->assertSame(BookingStatus::PendingReview, $guest->fresh()->status);
    }

    public function test_the_workflow_re_checks_the_window_even_if_the_policy_is_bypassed(): void
    {
        $booking = Booking::factory()->forClient($this->client)->scheduledOn('2026-12-01', '15:00', '17:00')->create();

        $this->expectException(InvalidBookingTransition::class);
        app(BookingWorkflow::class)->cancelByClient($booking, $this->client, 'Bypass attempt');
    }

    public function test_administrators_cannot_use_the_client_portal(): void
    {
        $booking = Booking::factory()->forClient($this->client)->create();

        $this->actingAs($this->admin)->get(route('client.bookings.show', $booking))->assertForbidden();
        $this->actingAs($this->admin)->post(route('client.bookings.cancel', $booking), ['reason' => 'x x x'])->assertForbidden();
    }
}
