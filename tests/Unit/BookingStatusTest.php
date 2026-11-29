<?php

namespace Tests\Unit;

use App\Enums\BookingStatus;
use PHPUnit\Framework\TestCase;

class BookingStatusTest extends TestCase
{
    public function test_exactly_the_nine_statuses_from_the_client_document_exist(): void
    {
        $this->assertSame(
            ['Pending Review', 'Awaiting Client Response', 'Confirmed', 'Scheduled', 'Postponed', 'Completed', 'Did Not Proceed', 'Declined', 'Cancelled'],
            array_map(fn (BookingStatus $status) => $status->label(), BookingStatus::cases()),
        );
    }

    public function test_final_statuses(): void
    {
        $final = array_values(array_filter(BookingStatus::cases(), fn (BookingStatus $status) => $status->isFinal()));

        $this->assertEqualsCanonicalizing(
            [BookingStatus::Completed, BookingStatus::Declined, BookingStatus::Cancelled, BookingStatus::DidNotProceed],
            $final,
        );
    }

    public function test_statuses_that_require_a_reason(): void
    {
        $requiringReason = array_values(array_filter(BookingStatus::cases(), fn (BookingStatus $status) => $status->requiresReason()));

        $this->assertEqualsCanonicalizing(
            [BookingStatus::Declined, BookingStatus::Cancelled, BookingStatus::Postponed, BookingStatus::DidNotProceed],
            $requiringReason,
        );
    }

    public function test_every_status_has_a_badge_tone(): void
    {
        foreach (BookingStatus::cases() as $status) {
            $this->assertContains($status->tone(), ['neutral', 'brand', 'success', 'warning', 'danger', 'info']);
        }
    }
}
