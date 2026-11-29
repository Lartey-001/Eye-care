<?php

namespace Tests\Feature\Workflow;

use App\Enums\ActorType;
use App\Enums\AlternativeStatus;
use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingTransition;
use App\Models\Booking;
use App\Models\BookingAlternative;
use App\Models\StaffProfile;
use App\Models\User;
use App\Notifications\ActivityCompleted;
use App\Notifications\AlternativeProposed;
use App\Notifications\AlternativeResponseReceived;
use App\Notifications\BookingStatusChanged;
use App\Services\BookingWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private BookingWorkflow $workflow;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->workflow = app(BookingWorkflow::class);
        $this->admin = User::factory()->adminWithTwoFactor()->create();
    }

    private function assertRequesterNotified(string $notification, Booking $booking, ?callable $extra = null): void
    {
        Notification::assertSentOnDemand($notification, function ($sent, $channels, AnonymousNotifiable $notifiable) use ($booking, $extra) {
            return $notifiable->routes['mail'] === [$booking->contact_email => $booking->contact_name]
                && $sent->booking->is($booking)
                && ($extra === null || $extra($sent));
        });
    }

    public function test_confirming_agrees_the_date_records_history_and_emails_the_requester(): void
    {
        $booking = Booking::factory()->create();
        $date = now()->addWeeks(3)->toDateString();

        $result = $this->workflow->confirm($booking, $this->admin, $date, 'Team available.');

        $this->assertSame(BookingStatus::Confirmed, $result->status);
        $this->assertSame($date, $result->scheduled_date->toDateString());
        $history = $booking->statusHistories()->reorder('id', 'desc')->first();
        $this->assertSame(BookingStatus::PendingReview, $history->from_status);
        $this->assertSame(BookingStatus::Confirmed, $history->to_status);
        $this->assertSame(ActorType::Admin, $history->actor_type);
        $this->assertSame($this->admin->id, $history->changed_by);
        $this->assertSame('Team available.', $history->reason);
        $this->assertRequesterNotified(BookingStatusChanged::class, $booking, fn ($n) => $n->status === BookingStatus::Confirmed);
    }

    public function test_a_past_date_cannot_be_agreed(): void
    {
        $this->expectException(InvalidBookingTransition::class);

        $this->workflow->confirm(Booking::factory()->create(), $this->admin, now()->subDay()->toDateString());
    }

    public function test_proposing_an_alternative_waits_for_the_requester_and_emails_a_response_link(): void
    {
        $booking = Booking::factory()->create();

        $alternative = $this->workflow->proposeAlternative($booking, $this->admin, [
            'proposed_date' => now()->addMonth()->toDateString(),
            'starts_at' => '10:00',
            'ends_at' => '12:00',
            'venue' => 'Community hall',
            'message' => 'Our team is booked on your preferred date.',
        ]);

        $this->assertSame(BookingStatus::AwaitingClientResponse, $booking->fresh()->status);
        $this->assertSame(AlternativeStatus::Pending, $alternative->status);
        $this->assertSame($this->admin->id, $alternative->proposed_by);
        $this->assertRequesterNotified(AlternativeProposed::class, $booking, fn ($n) => $n->alternative->is($alternative));
    }

    public function test_a_new_proposal_replaces_an_unanswered_one_without_a_second_status_change(): void
    {
        $booking = Booking::factory()->create();
        $first = $this->workflow->proposeAlternative($booking, $this->admin, ['proposed_date' => now()->addMonth()->toDateString(), 'message' => 'First']);
        $second = $this->workflow->proposeAlternative($booking->fresh(), $this->admin, ['proposed_date' => now()->addMonths(2)->toDateString(), 'message' => 'Second']);

        $this->assertSame(AlternativeStatus::Superseded, $first->fresh()->status);
        $this->assertSame(AlternativeStatus::Pending, $second->fresh()->status);
        $this->assertSame(1, $booking->statusHistories()->where('to_status', BookingStatus::AwaitingClientResponse->value)->count());
    }

    public function test_accepting_a_proposal_confirms_the_booking_with_the_proposed_arrangements(): void
    {
        $reviewer = $this->admin;
        $booking = Booking::factory()->create();
        $alternative = $this->workflow->proposeAlternative($booking, $this->admin, [
            'proposed_date' => now()->addMonth()->toDateString(), 'starts_at' => '10:00', 'ends_at' => '12:00', 'venue' => 'Hall B', 'message' => 'Alternative',
        ]);

        $result = $this->workflow->acceptAlternative($alternative);

        $this->assertSame(BookingStatus::Confirmed, $result->status);
        $this->assertSame($alternative->proposed_date->toDateString(), $result->scheduled_date->toDateString());
        $this->assertSame('10:00:00', $result->starts_at);
        $this->assertSame('Hall B', $result->venue);
        $this->assertSame(AlternativeStatus::Accepted, $alternative->fresh()->status);
        $this->assertSame(ActorType::Guest, $booking->statusHistories()->reorder('id', 'desc')->first()->actor_type);
        Notification::assertSentTo($reviewer, AlternativeResponseReceived::class);
        $this->assertRequesterNotified(BookingStatusChanged::class, $booking, fn ($n) => $n->status === BookingStatus::Confirmed);
    }

    public function test_declining_a_proposal_returns_the_request_for_review(): void
    {
        $booking = Booking::factory()->create();
        $alternative = $this->workflow->proposeAlternative($booking, $this->admin, ['proposed_date' => now()->addMonth()->toDateString(), 'message' => 'Alt']);

        $result = $this->workflow->declineAlternative($alternative, 'We need a weekday.');

        $this->assertSame(BookingStatus::PendingReview, $result->status);
        $this->assertSame(AlternativeStatus::Declined, $alternative->fresh()->status);
        $this->assertSame('We need a weekday.', $alternative->fresh()->response_note);
        $this->assertStringContainsString('We need a weekday.', $booking->statusHistories()->reorder('id', 'desc')->first()->reason);
        Notification::assertSentTo($this->admin, AlternativeResponseReceived::class);
    }

    public function test_an_answered_or_replaced_proposal_cannot_be_answered_again(): void
    {
        $booking = Booking::factory()->create();
        $alternative = $this->workflow->proposeAlternative($booking, $this->admin, ['proposed_date' => now()->addMonth()->toDateString(), 'message' => 'Alt']);
        $this->workflow->acceptAlternative($alternative);

        $this->expectException(InvalidBookingTransition::class);
        $this->workflow->declineAlternative($alternative);
    }

    /**
     * @return array<string, array{0: string, 1: BookingStatus, 2: BookingStatus}>
     */
    public static function reasonedChanges(): array
    {
        return [
            'decline a pending request' => ['decline', BookingStatus::PendingReview, BookingStatus::Declined],
            'postpone a confirmed booking' => ['postpone', BookingStatus::Confirmed, BookingStatus::Postponed],
            'postpone a scheduled booking' => ['postpone', BookingStatus::Scheduled, BookingStatus::Postponed],
            'cancel a pending request' => ['cancel', BookingStatus::PendingReview, BookingStatus::Cancelled],
            'cancel a postponed booking' => ['cancel', BookingStatus::Postponed, BookingStatus::Cancelled],
        ];
    }

    #[DataProvider('reasonedChanges')]
    public function test_changes_that_need_a_reason_record_it_and_tell_the_requester(string $method, BookingStatus $from, BookingStatus $to): void
    {
        $booking = Booking::factory()->withStatus($from)->create();

        $result = $this->workflow->{$method}($booking, $this->admin, '  Venue unavailable.  ');

        $this->assertSame($to, $result->status);
        $this->assertSame('Venue unavailable.', $booking->statusHistories()->reorder('id', 'desc')->first()->reason);
        $this->assertRequesterNotified(BookingStatusChanged::class, $booking, fn ($n) => $n->status === $to && $n->reason === 'Venue unavailable.');
    }

    #[DataProvider('reasonedChanges')]
    public function test_a_blank_reason_is_refused(string $method, BookingStatus $from, BookingStatus $to): void
    {
        $booking = Booking::factory()->withStatus($from)->create();

        try {
            $this->workflow->{$method}($booking, $this->admin, '   ');
            $this->fail('A blank reason was accepted.');
        } catch (InvalidBookingTransition $exception) {
            $this->assertStringContainsString('reason is required', $exception->getMessage());
        }

        $this->assertSame($from, $booking->fresh()->status);
        Notification::assertNothingSent();
    }

    /**
     * @return array<string, array{0: BookingStatus}>
     */
    public static function finalStatuses(): array
    {
        return array_map(fn (BookingStatus $status) => [$status], [
            'completed' => BookingStatus::Completed,
            'declined' => BookingStatus::Declined,
            'cancelled' => BookingStatus::Cancelled,
            'did not proceed' => BookingStatus::DidNotProceed,
        ]);
    }

    #[DataProvider('finalStatuses')]
    public function test_final_bookings_cannot_be_changed(BookingStatus $final): void
    {
        $booking = Booking::factory()->withStatus($final)->create();

        foreach ([
            fn () => $this->workflow->cancel($booking, $this->admin, 'Reason'),
            fn () => $this->workflow->postpone($booking, $this->admin, 'Reason'),
            fn () => $this->workflow->confirm($booking, $this->admin, now()->addWeek()->toDateString()),
            fn () => $this->workflow->proposeAlternative($booking, $this->admin, ['proposed_date' => now()->addWeek()->toDateString(), 'message' => 'x']),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail("A {$final->label()} booking was changed.");
            } catch (InvalidBookingTransition) {
            }
        }

        $this->assertSame($final, $booking->fresh()->status);
        $this->assertSame(0, $booking->statusHistories()->count());
    }

    public function test_steps_cannot_be_skipped(): void
    {
        $pending = Booking::factory()->create();

        $this->expectException(InvalidBookingTransition::class);
        $this->expectExceptionMessage('A booking that is Pending Review cannot be changed to Completed.');

        $this->workflow->complete($pending->forceFill(['scheduled_date' => today()]), $this->admin);
    }

    public function test_a_confirmed_booking_cannot_be_confirmed_again(): void
    {
        $this->expectException(InvalidBookingTransition::class);

        $this->workflow->confirm(Booking::factory()->withStatus(BookingStatus::Confirmed)->create(), $this->admin, now()->addWeek()->toDateString());
    }

    public function test_completion_is_only_possible_on_or_after_the_activity_date(): void
    {
        $booking = Booking::factory()->scheduledOn(now()->addDays(3)->toDateString())->create();

        try {
            $this->workflow->complete($booking, $this->admin);
            $this->fail('Completed before the activity date.');
        } catch (InvalidBookingTransition $exception) {
            $this->assertStringContainsString('on or after the day of the activity', $exception->getMessage());
        }

        $this->travelTo(now()->addDays(3));
        $result = $this->workflow->complete($booking->fresh(), $this->admin);

        $this->assertSame(BookingStatus::Completed, $result->status);
        $this->assertRequesterNotified(ActivityCompleted::class, $booking);
    }

    public function test_did_not_proceed_needs_the_date_to_be_reached_and_a_reason(): void
    {
        $booking = Booking::factory()->scheduledOn(today()->toDateString())->create();

        $result = $this->workflow->markDidNotProceed($booking, $this->admin, 'Nobody attended.');

        $this->assertSame(BookingStatus::DidNotProceed, $result->status);
        $this->assertRequesterNotified(BookingStatusChanged::class, $booking, fn ($n) => $n->status === BookingStatus::DidNotProceed);
    }

    public function test_a_stale_copy_of_a_booking_cannot_overwrite_a_newer_status(): void
    {
        $booking = Booking::factory()->create();
        $staleCopy = Booking::find($booking->id);

        $this->workflow->decline($booking, $this->admin, 'No capacity.');

        $this->expectException(InvalidBookingTransition::class);
        $this->workflow->confirm($staleCopy, $this->admin, now()->addWeek()->toDateString());
    }

    public function test_scheduling_requires_staff(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Confirmed)->create();

        $this->expectException(InvalidBookingTransition::class);
        $this->workflow->schedule($booking, $this->admin, ['starts_at' => '09:00', 'ends_at' => '11:00', 'venue' => 'Hall'], []);
    }

    public function test_inactive_staff_cannot_be_assigned(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Confirmed)->create();
        $inactive = StaffProfile::factory()->inactive()->create();

        $this->expectException(InvalidBookingTransition::class);
        $this->workflow->schedule($booking, $this->admin, ['starts_at' => '09:00', 'ends_at' => '11:00', 'venue' => 'Hall'], [$inactive->id]);
    }

    public function test_postponed_bookings_resume_through_a_new_proposal(): void
    {
        $booking = Booking::factory()->withStatus(BookingStatus::Postponed)->create();

        $alternative = $this->workflow->proposeAlternative($booking, $this->admin, ['proposed_date' => now()->addMonth()->toDateString(), 'message' => 'New date']);
        $result = $this->workflow->acceptAlternative($alternative);

        $this->assertSame(BookingStatus::Confirmed, $result->status);
        $this->assertNull($result->reminder_sent_at);
    }

    public function test_unanswered_proposals_are_kept_when_a_booking_is_cancelled_but_cannot_then_be_accepted(): void
    {
        $booking = Booking::factory()->create();
        $alternative = $this->workflow->proposeAlternative($booking, $this->admin, ['proposed_date' => now()->addMonth()->toDateString(), 'message' => 'Alt']);
        $this->workflow->cancel($booking->fresh(), $this->admin, 'Requester phoned to cancel.');

        $this->expectException(InvalidBookingTransition::class);
        $this->workflow->acceptAlternative(BookingAlternative::find($alternative->id));
    }
}
