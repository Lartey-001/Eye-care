<?php

namespace Tests\Unit;

use App\Enums\BookingStatus as S;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The full transition matrix from §5 (with the Q-01…Q-04 defaults). Every pair not listed must be refused.
 */
class BookingStatusTransitionsTest extends TestCase
{
    /**
     * @return array<string, list<S>>
     */
    private static function allowed(): array
    {
        return [
            S::PendingReview->value => [S::Confirmed, S::AwaitingClientResponse, S::Declined, S::Cancelled],
            S::AwaitingClientResponse->value => [S::Confirmed, S::PendingReview, S::Cancelled],
            S::Confirmed->value => [S::Scheduled, S::AwaitingClientResponse, S::Postponed, S::Cancelled],
            S::Scheduled->value => [S::Completed, S::DidNotProceed, S::AwaitingClientResponse, S::Postponed, S::Cancelled],
            S::Postponed->value => [S::AwaitingClientResponse, S::Cancelled],
            S::Completed->value => [],
            S::DidNotProceed->value => [],
            S::Declined->value => [],
            S::Cancelled->value => [],
        ];
    }

    /**
     * @return array<string, array{0: S, 1: S, 2: bool}>
     */
    public static function everyPair(): array
    {
        $pairs = [];
        foreach (S::cases() as $from) {
            foreach (S::cases() as $to) {
                $pairs["{$from->value} → {$to->value}"] = [$from, $to, in_array($to, self::allowed()[$from->value], true)];
            }
        }

        return $pairs;
    }

    #[DataProvider('everyPair')]
    public function test_transition_is_allowed_only_when_listed(S $from, S $to, bool $expected): void
    {
        $this->assertSame($expected, $from->canTransitionTo($to));
    }

    public function test_final_statuses_allow_no_further_change(): void
    {
        foreach (S::cases() as $status) {
            if ($status->isFinal()) {
                $this->assertSame([], $status->allowedTransitions(), "{$status->label()} must be final");
            }
        }
    }

    public function test_alternatives_can_be_proposed_only_from_open_statuses(): void
    {
        $this->assertTrue(S::PendingReview->acceptsProposals());
        $this->assertTrue(S::AwaitingClientResponse->acceptsProposals());
        $this->assertTrue(S::Confirmed->acceptsProposals());
        $this->assertTrue(S::Scheduled->acceptsProposals());
        $this->assertTrue(S::Postponed->acceptsProposals());
        $this->assertFalse(S::Completed->acceptsProposals());
        $this->assertFalse(S::Declined->acceptsProposals());
        $this->assertFalse(S::Cancelled->acceptsProposals());
        $this->assertFalse(S::DidNotProceed->acceptsProposals());
    }

    public function test_every_status_has_requester_wording(): void
    {
        foreach (S::cases() as $status) {
            $this->assertNotSame('', $status->requesterMessage());
        }
    }
}
