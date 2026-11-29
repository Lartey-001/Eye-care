<?php

namespace App\Services;

use App\Enums\ActorType;
use App\Enums\AlternativeStatus;
use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingTransition;
use App\Exceptions\StaffConflictException;
use App\Models\Booking;
use App\Models\BookingAlternative;
use App\Models\StaffProfile;
use App\Models\User;
use App\Notifications\ActivityCompleted;
use App\Notifications\AlternativeProposed;
use App\Notifications\AlternativeResponseReceived;
use App\Notifications\BookingCancelledByClient;
use App\Notifications\BookingStatusChanged;
use App\Notifications\BookingUpdate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * The single entry point for changing a booking's status (client review document §5).
 *
 * Every change: is checked against BookingStatus::allowedTransitions(); requires a reason where §5 asks
 * for one; is made with the booking row locked inside a transaction together with its history entry;
 * sends the matching email after the transaction commits; posts an in-portal message to the client who
 * owns the booking; and, when an administrator acted, writes an audit-log entry. Who may call which
 * method (permissions) is enforced by the controllers; guests reach requester actions through signed links.
 */
class BookingWorkflow
{
    public function __construct(
        private StaffConflictChecker $conflicts,
        private AuditLogger $audit,
    ) {}

    /**
     * Accept a pending request and agree its date (Pending Review → Confirmed).
     */
    public function confirm(Booking $booking, User $admin, string $date, ?string $note = null): Booking
    {
        if ($date < now()->toDateString()) {
            throw InvalidBookingTransition::because('The agreed date cannot be in the past.');
        }

        $booking = $this->transition($booking, BookingStatus::Confirmed, ActorType::Admin, $admin, $note, [
            'scheduled_date' => $date,
            'reminder_sent_at' => null,
        ], expectedFrom: [BookingStatus::PendingReview]);

        $this->notifyRequester($booking, BookingStatus::Confirmed, $note);

        return $booking;
    }

    /**
     * Propose another date or arrangement. Moves the booking to Awaiting Client Response, or replaces
     * an earlier unanswered proposal if it is already waiting.
     *
     * @param  array{proposed_date: string, starts_at?: ?string, ends_at?: ?string, venue?: ?string, message?: ?string}  $data
     */
    public function proposeAlternative(Booking $booking, User $admin, array $data): BookingAlternative
    {
        if ($data['proposed_date'] < now()->toDateString()) {
            throw InvalidBookingTransition::because('The proposed date cannot be in the past.');
        }

        $alternative = DB::transaction(function () use ($booking, $admin, $data): BookingAlternative {
            $locked = Booking::lockForUpdate()->findOrFail($booking->getKey());

            if (! $locked->status->acceptsProposals()) {
                throw InvalidBookingTransition::notAllowed($locked->status, BookingStatus::AwaitingClientResponse);
            }

            $locked->alternatives()->where('status', AlternativeStatus::Pending->value)
                ->update(['status' => AlternativeStatus::Superseded->value, 'updated_at' => now()]);

            $alternative = new BookingAlternative([
                'proposed_date' => $data['proposed_date'],
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'venue' => $data['venue'] ?? null,
                'message' => $data['message'] ?? null,
            ]);
            $alternative->booking()->associate($locked);
            $alternative->forceFill(['proposed_by' => $admin->getKey(), 'status' => AlternativeStatus::Pending])->save();

            if ($locked->status !== BookingStatus::AwaitingClientResponse) {
                $this->applyTransition($locked, BookingStatus::AwaitingClientResponse, ActorType::Admin, $admin, $data['message'] ?? null);
            }

            $this->audit->record('booking.alternative_proposed', $locked, [], [
                'proposed_date' => $data['proposed_date'],
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'venue' => $data['venue'] ?? null,
            ], "Alternative proposed for {$locked->reference}", $admin);

            return $alternative;
        });

        $alternative->setRelation('booking', $booking->refresh());
        $booking->requesterNotifiable()->notify(new AlternativeProposed($alternative));
        $this->postToClientPortal($booking, 'Please respond to our proposal',
            "We have proposed {$alternative->proposed_date->format('l j F Y')} for request {$booking->reference}. Please accept or decline it.");

        return $alternative;
    }

    /**
     * The requester accepts a proposal (Awaiting Client Response → Confirmed with the proposed arrangements).
     * $client is the signed-in owner when answered from the portal; null when answered through the email link.
     */
    public function acceptAlternative(BookingAlternative $alternative, ?User $client = null): Booking
    {
        $booking = DB::transaction(function () use ($alternative, $client): Booking {
            $locked = Booking::lockForUpdate()->findOrFail($alternative->booking_id);
            $this->assertAnswerable($locked, $alternative);

            $alternative->forceFill(['status' => AlternativeStatus::Accepted, 'responded_at' => now()])->save();

            return $this->applyTransition($locked, BookingStatus::Confirmed, $client ? ActorType::Client : ActorType::Guest, $client, null, [
                'scheduled_date' => $alternative->proposed_date->toDateString(),
                'starts_at' => $alternative->starts_at,
                'ends_at' => $alternative->ends_at,
                'venue' => $alternative->venue,
                'reminder_sent_at' => null,
            ]);
        });

        $this->notifyRequester($booking, BookingStatus::Confirmed);
        $this->notifyReviewers(new AlternativeResponseReceived($alternative->setRelation('booking', $booking)));

        return $booking;
    }

    /**
     * The requester declines a proposal; the request goes back for review (Q-01).
     */
    public function declineAlternative(BookingAlternative $alternative, ?string $note = null, ?User $client = null): Booking
    {
        $note = filled($note) ? trim($note) : null;

        $booking = DB::transaction(function () use ($alternative, $note, $client): Booking {
            $locked = Booking::lockForUpdate()->findOrFail($alternative->booking_id);
            $this->assertAnswerable($locked, $alternative);

            $alternative->forceFill(['status' => AlternativeStatus::Declined, 'responded_at' => now(), 'response_note' => $note])->save();

            return $this->applyTransition($locked, BookingStatus::PendingReview, $client ? ActorType::Client : ActorType::Guest, $client,
                'The requester declined the proposed alternative.'.($note ? ' Comment: '.$note : ''));
        });

        $this->notifyReviewers(new AlternativeResponseReceived($alternative->setRelation('booking', $booking)));

        return $booking;
    }

    /**
     * The client cancels their own booking from the portal, within the cancellation rules (D-07).
     */
    public function cancelByClient(Booking $booking, User $client, string $reason): Booking
    {
        if ($booking->user_id === null || $booking->user_id !== $client->getKey()) {
            throw InvalidBookingTransition::because('Only the owner of a booking can cancel it online.');
        }

        $booking = DB::transaction(function () use ($booking, $client, $reason): Booking {
            $locked = Booking::lockForUpdate()->findOrFail($booking->getKey());

            if (! $locked->clientCanCancel()) {
                throw InvalidBookingTransition::because(
                    'This booking can no longer be cancelled online. Please contact us to make changes.'
                );
            }

            return $this->applyTransition($locked, BookingStatus::Cancelled, ActorType::Client, $client, $reason);
        });

        $reason = trim($reason);
        $this->notifyRequester($booking, BookingStatus::Cancelled, $reason);
        $this->notifyReviewers(new BookingCancelledByClient($booking, $reason));

        return $booking;
    }

    /**
     * Finalise time, venue and staff. Confirmed → Scheduled, or update the details of a Scheduled booking.
     *
     * @param  array{starts_at: string, ends_at: string, venue: string}  $data
     * @param  list<int>  $staffIds
     *
     * @throws StaffConflictException when staff would be double-booked and $allowConflicts is false
     */
    public function schedule(Booking $booking, User $admin, array $data, array $staffIds, bool $allowConflicts = false): Booking
    {
        if (! in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::Scheduled], true)) {
            throw InvalidBookingTransition::notAllowed($booking->status, BookingStatus::Scheduled);
        }

        if ($staffIds === []) {
            throw InvalidBookingTransition::because('Assign at least one staff member before scheduling.');
        }

        $inactive = StaffProfile::whereKey($staffIds)->where('is_active', false)->exists();
        if ($inactive || StaffProfile::whereKey($staffIds)->count() !== count(array_unique($staffIds))) {
            throw InvalidBookingTransition::because('Only active staff members can be assigned.');
        }

        $conflicts = $this->conflicts->conflictsFor($booking, $staffIds, $booking->scheduled_date->toDateString(), $data['starts_at'], $data['ends_at']);
        if ($conflicts->isNotEmpty() && ! $allowConflicts) {
            throw new StaffConflictException($conflicts);
        }

        $wasScheduled = $booking->status === BookingStatus::Scheduled;

        $booking = DB::transaction(function () use ($booking, $admin, $data, $staffIds, $wasScheduled, $conflicts): Booking {
            $locked = Booking::lockForUpdate()->findOrFail($booking->getKey());
            $before = [
                'starts_at' => $locked->starts_at,
                'ends_at' => $locked->ends_at,
                'venue' => $locked->venue,
                'staff_ids' => $locked->staff()->pluck('staff_profiles.id')->all(),
            ];

            $timesChanged = substr((string) $locked->starts_at, 0, 5) !== substr($data['starts_at'], 0, 5);
            $schedule = [
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'venue' => $data['venue'],
            ] + ($timesChanged ? ['reminder_sent_at' => null] : []);

            $locked->staff()->sync(collect($staffIds)->mapWithKeys(fn ($id) => [(int) $id => ['assigned_by' => $admin->getKey()]])->all());

            if ($wasScheduled) {
                if ($locked->status !== BookingStatus::Scheduled) {
                    throw InvalidBookingTransition::notAllowed($locked->status, BookingStatus::Scheduled);
                }

                $locked->forceFill($schedule)->save();
            } else {
                $this->applyTransition($locked, BookingStatus::Scheduled, ActorType::Admin, $admin, null, $schedule, expectedFrom: [BookingStatus::Confirmed]);
            }

            $this->audit->record(
                $wasScheduled ? 'booking.schedule_updated' : 'booking.scheduled',
                $locked,
                $before,
                ['starts_at' => $data['starts_at'], 'ends_at' => $data['ends_at'], 'venue' => $data['venue'], 'staff_ids' => array_values(array_map('intval', $staffIds))],
                $conflicts->isNotEmpty() ? 'Assigned despite a staff clash.' : null,
                $admin,
            );

            return $locked;
        });

        $booking->load('staff');
        $this->notifyRequester($booking, BookingStatus::Scheduled, detailsUpdated: $wasScheduled);

        return $booking;
    }

    public function postpone(Booking $booking, User $admin, string $reason): Booking
    {
        return $this->changeWithReason($booking, BookingStatus::Postponed, $admin, $reason);
    }

    public function decline(Booking $booking, User $admin, string $reason): Booking
    {
        return $this->changeWithReason($booking, BookingStatus::Declined, $admin, $reason);
    }

    public function cancel(Booking $booking, User $admin, string $reason): Booking
    {
        return $this->changeWithReason($booking, BookingStatus::Cancelled, $admin, $reason);
    }

    public function markDidNotProceed(Booking $booking, User $admin, string $reason): Booking
    {
        $this->assertActivityDateReached($booking);

        return $this->changeWithReason($booking, BookingStatus::DidNotProceed, $admin, $reason);
    }

    /**
     * The activity has taken place (Scheduled → Completed). Aggregate figures are recorded separately (ScreeningOutcomeController).
     */
    public function complete(Booking $booking, User $admin): Booking
    {
        $this->assertActivityDateReached($booking);

        $booking = $this->transition($booking, BookingStatus::Completed, ActorType::Admin, $admin, null);

        $booking->requesterNotifiable()->notify(new ActivityCompleted($booking));
        $this->postToClientPortal($booking, 'Thank you', "Your screening activity {$booking->reference} is complete. We would welcome your feedback.");

        return $booking;
    }

    private function changeWithReason(Booking $booking, BookingStatus $to, User $admin, string $reason): Booking
    {
        $booking = $this->transition($booking, $to, ActorType::Admin, $admin, $reason);

        $this->notifyRequester($booking, $to, trim($reason));

        return $booking;
    }

    /**
     * Lock, validate and apply one status change inside its own transaction.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<BookingStatus>|null  $expectedFrom  extra restriction on the starting status for this action
     */
    private function transition(Booking $booking, BookingStatus $to, ActorType $actor, ?User $user, ?string $reason, array $attributes = [], ?array $expectedFrom = null): Booking
    {
        return DB::transaction(function () use ($booking, $to, $actor, $user, $reason, $attributes, $expectedFrom): Booking {
            $locked = Booking::lockForUpdate()->findOrFail($booking->getKey());

            return $this->applyTransition($locked, $to, $actor, $user, $reason, $attributes, $expectedFrom);
        });
    }

    /**
     * Apply a status change to an already-locked booking, record it in the history and, for
     * administrator actions, in the audit log.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<BookingStatus>|null  $expectedFrom
     */
    private function applyTransition(Booking $locked, BookingStatus $to, ActorType $actor, ?User $user, ?string $reason, array $attributes = [], ?array $expectedFrom = null): Booking
    {
        $from = $locked->status;

        if (! $from->canTransitionTo($to) || ($expectedFrom !== null && ! in_array($from, $expectedFrom, true))) {
            throw InvalidBookingTransition::notAllowed($from, $to);
        }

        $reason = filled($reason) ? trim($reason) : null;
        if ($to->requiresReason() && $reason === null) {
            throw InvalidBookingTransition::reasonRequired($to);
        }

        $locked->forceFill($attributes + ['status' => $to, 'status_changed_at' => now()])->save();

        $locked->statusHistories()->create([
            'from_status' => $from,
            'to_status' => $to,
            'changed_by' => $user?->getKey(),
            'actor_type' => $actor,
            'reason' => $reason,
        ]);

        if ($actor === ActorType::Admin) {
            $this->audit->record('booking.status_changed', $locked,
                ['status' => $from->value],
                array_filter(['status' => $to->value, 'reason' => $reason, 'scheduled_date' => $attributes['scheduled_date'] ?? null], fn ($value) => $value !== null),
                "{$locked->reference}: {$from->label()} → {$to->label()}",
                $user,
            );
        }

        return $locked;
    }

    private function assertAnswerable(Booking $booking, BookingAlternative $alternative): void
    {
        $alternative->refresh();

        if (! $alternative->isPending() || $booking->status !== BookingStatus::AwaitingClientResponse) {
            throw InvalidBookingTransition::because('This proposal has already been answered or replaced.');
        }
    }

    private function assertActivityDateReached(Booking $booking): void
    {
        if (! $booking->scheduled_date || $booking->scheduled_date->isFuture()) {
            throw InvalidBookingTransition::because('This can only be recorded on or after the day of the activity.');
        }
    }

    private function notifyRequester(Booking $booking, BookingStatus $status, ?string $reason = null, bool $detailsUpdated = false): void
    {
        $booking->requesterNotifiable()->notify(new BookingStatusChanged($booking, $status, $reason, $detailsUpdated));

        $this->postToClientPortal(
            $booking,
            $detailsUpdated ? 'Schedule updated' : 'Now '.$status->label(),
            $detailsUpdated ? "The arrangements for {$booking->reference} have changed." : $status->requesterMessage(),
        );
    }

    /**
     * In-portal message for the client account that owns the booking (guests have none).
     */
    private function postToClientPortal(Booking $booking, string $title, string $message): void
    {
        $owner = $booking->user_id ? User::find($booking->user_id) : null;

        $owner?->notify(new BookingUpdate($booking, $title, $message));
    }

    private function notifyReviewers(object $notification): void
    {
        Notification::send(User::bookingReviewers()->get(), $notification);
    }
}
