<?php

namespace Tests\Feature\Booking;

use App\Services\BookingReferenceGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookingReferenceGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_references_follow_the_agreed_format_and_increase(): void
    {
        $generator = app(BookingReferenceGenerator::class);

        $this->assertSame('EC-2026-0001', $generator->next(2026));
        $this->assertSame('EC-2026-0002', $generator->next(2026));
        $this->assertSame('EC-2026-0003', $generator->next(2026));
    }

    public function test_each_year_has_its_own_sequence(): void
    {
        $generator = app(BookingReferenceGenerator::class);

        $generator->next(2026);
        $generator->next(2026);

        $this->assertSame('EC-2027-0001', $generator->next(2027));
        $this->assertSame('EC-2026-0003', $generator->next(2026));
    }

    public function test_the_current_year_is_used_by_default(): void
    {
        $this->travelTo('2028-03-01');

        $this->assertSame('EC-2028-0001', app(BookingReferenceGenerator::class)->next());
    }

    public function test_numbers_keep_growing_after_9999(): void
    {
        DB::table('booking_reference_sequences')->insert(['year' => 2026, 'last_number' => 9999, 'created_at' => now(), 'updated_at' => now()]);

        $this->assertSame('EC-2026-10000', app(BookingReferenceGenerator::class)->next(2026));
    }

    public function test_many_allocations_never_repeat(): void
    {
        $generator = app(BookingReferenceGenerator::class);

        $references = collect(range(1, 200))->map(fn () => $generator->next(2026));

        $this->assertCount(200, $references->unique());
        $this->assertSame('EC-2026-0200', $references->last());
    }
}
