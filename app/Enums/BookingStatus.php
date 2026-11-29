<?php

namespace App\Enums;

/**
 * The nine booking statuses defined in section 5 of the client review document.
 *
 * Allowed transitions between statuses are enforced by the booking workflow service (Phase 4).
 */
enum BookingStatus: string
{
    case PendingReview = 'pending_review';
    case AwaitingClientResponse = 'awaiting_client_response';
    case Confirmed = 'confirmed';
    case Scheduled = 'scheduled';
    case Postponed = 'postponed';
    case Completed = 'completed';
    case DidNotProceed = 'did_not_proceed';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingReview => 'Pending Review',
            self::AwaitingClientResponse => 'Awaiting Client Response',
            self::Confirmed => 'Confirmed',
            self::Scheduled => 'Scheduled',
            self::Postponed => 'Postponed',
            self::Completed => 'Completed',
            self::DidNotProceed => 'Did Not Proceed',
            self::Declined => 'Declined',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Badge tone used by the UI (see components/ui/badge).
     */
    public function tone(): string
    {
        return match ($this) {
            self::PendingReview => 'info',
            self::AwaitingClientResponse, self::Postponed => 'warning',
            self::Confirmed, self::Scheduled => 'brand',
            self::Completed => 'success',
            self::DidNotProceed, self::Declined, self::Cancelled => 'neutral',
        };
    }

    /**
     * Final statuses cannot change; a repeat activity needs a new request (§5).
     * Did Not Proceed is treated as final pending client confirmation (Q-02).
     */
    public function isFinal(): bool
    {
        return in_array($this, [self::Completed, self::Declined, self::Cancelled, self::DidNotProceed], true);
    }

    /**
     * Statuses that require a reason when entered (§5, business rule BR-05).
     */
    public function requiresReason(): bool
    {
        return in_array($this, [self::Declined, self::Cancelled, self::Postponed, self::DidNotProceed], true);
    }

    /**
     * Statuses that occupy a date on the operational calendar.
     *
     * @return list<self>
     */
    public static function onCalendar(): array
    {
        return [self::Confirmed, self::Scheduled];
    }

    /**
     * The statuses this status may move to (client review document §5; gaps filled by Q-01…Q-04).
     *
     * Proposing an alternative while already awaiting a response replaces the earlier proposal
     * without a status change, so AwaitingClientResponse does not list itself.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PendingReview => [self::Confirmed, self::AwaitingClientResponse, self::Declined, self::Cancelled],
            self::AwaitingClientResponse => [self::Confirmed, self::PendingReview, self::Cancelled],
            self::Confirmed => [self::Scheduled, self::AwaitingClientResponse, self::Postponed, self::Cancelled],
            self::Scheduled => [self::Completed, self::DidNotProceed, self::AwaitingClientResponse, self::Postponed, self::Cancelled],
            self::Postponed => [self::AwaitingClientResponse, self::Cancelled],
            self::Completed, self::Declined, self::Cancelled, self::DidNotProceed => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    /**
     * Whether an administrator may propose an alternative date or arrangement from this status.
     */
    public function acceptsProposals(): bool
    {
        return $this === self::AwaitingClientResponse || $this->canTransitionTo(self::AwaitingClientResponse);
    }

    /**
     * Wording used in the "status changed" email to the requester.
     */
    public function requesterMessage(): string
    {
        return match ($this) {
            self::PendingReview => 'Your request is back with our team for review.',
            self::AwaitingClientResponse => 'We have proposed an alternative arrangement and are waiting for your reply.',
            self::Confirmed => 'Good news: we have confirmed your request and the date is agreed. We will send the final details, including the time and venue, once our team is assigned.',
            self::Scheduled => 'Your screening is scheduled. The date, time, venue and our team are now finalised.',
            self::Postponed => 'Your screening has been postponed. We will contact you to agree a new date.',
            self::Completed => 'Your screening activity has taken place. Thank you for working with us.',
            self::DidNotProceed => 'Your scheduled screening did not take place.',
            self::Declined => 'Unfortunately we are unable to accept your request.',
            self::Cancelled => 'Your screening request has been cancelled.',
        };
    }
}
