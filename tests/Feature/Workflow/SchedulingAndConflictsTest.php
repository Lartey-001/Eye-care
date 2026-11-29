<?php

namespace Tests\Feature\Workflow;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\StaffProfile;
use App\Models\User;
use App\Notifications\BookingStatusChanged;
use App\Services\StaffConflictChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SchedulingAndConflictsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private StaffProfile $nurse;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->admin = User::factory()->adminWithTwoFactor()->create();
        $this->nurse = StaffProfile::factory()->create(['name' => 'Nurse Abena']);
        $this->date = now()->addWeek()->toDateString();
    }

    private function confirmedBooking(): Booking
    {
        return Booking::factory()->withStatus(BookingStatus::Confirmed)->create(['scheduled_date' => $this->date, 'starts_at' => null, 'ends_at' => null, 'venue' => null]);
    }

    private function existingAssignment(string $start, string $end, BookingStatus $status = BookingStatus::Scheduled, ?string $date = null): Booking
    {
        $other = Booking::factory()->withStatus($status)->create(['scheduled_date' => $date ?? $this->date, 'starts_at' => $start, 'ends_at' => $end]);
        $other->staff()->attach($this->nurse);

        return $other;
    }

    public function test_scheduling_sets_time_venue_and_staff_and_emails_the_requester(): void
    {
        $booking = $this->confirmedBooking();

        $this->actingAs($this->admin)->post(route('admin.bookings.schedule', $booking), [
            'starts_at' => '09:00',
            'ends_at' => '13:00',
            'venue' => 'Main assembly hall',
            'staff_ids' => [$this->nurse->id],
        ])->assertRedirect(route('admin.bookings.show', $booking))->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame(BookingStatus::Scheduled, $booking->status);
        $this->assertSame('09:00 – 13:00', $booking->timeRange());
        $this->assertSame('Main assembly hall', $booking->venue);
        $this->assertSame($this->admin->id, $booking->staff()->sole()->pivot->assigned_by);
        Notification::assertSentOnDemand(BookingStatusChanged::class, fn ($n) => $n->status === BookingStatus::Scheduled && ! $n->detailsUpdated);
    }

    public function test_updating_a_scheduled_booking_keeps_its_status_and_sends_updated_details(): void
    {
        $booking = Booking::factory()->scheduledOn($this->date, '09:00', '12:00')->create();
        $booking->staff()->attach($this->nurse);
        $colleague = StaffProfile::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.bookings.schedule', $booking), [
            'starts_at' => '10:00', 'ends_at' => '13:00', 'venue' => 'Room 4', 'staff_ids' => [$colleague->id],
        ])->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame(BookingStatus::Scheduled, $booking->status);
        $this->assertSame([$colleague->id], $booking->staff->pluck('id')->all());
        Notification::assertSentOnDemand(BookingStatusChanged::class, fn ($n) => $n->detailsUpdated);
    }

    public function test_scheduling_validates_its_input(): void
    {
        $booking = $this->confirmedBooking();
        $inactive = StaffProfile::factory()->inactive()->create();

        $this->actingAs($this->admin)->from(route('admin.bookings.show', $booking))->post(route('admin.bookings.schedule', $booking), [
            'starts_at' => '13:00', 'ends_at' => '09:00', 'venue' => '', 'staff_ids' => [$inactive->id],
        ])->assertSessionHasErrors(['ends_at', 'venue', 'staff_ids.0']);

        $this->actingAs($this->admin)->from(route('admin.bookings.show', $booking))->post(route('admin.bookings.schedule', $booking), [
            'starts_at' => '09:00', 'ends_at' => '10:00', 'venue' => 'Hall', 'staff_ids' => [],
        ])->assertSessionHasErrors('staff_ids');

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_a_pending_request_cannot_be_scheduled(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($this->admin)->from(route('admin.bookings.show', $booking))->post(route('admin.bookings.schedule', $booking), [
            'starts_at' => '09:00', 'ends_at' => '10:00', 'venue' => 'Hall', 'staff_ids' => [$this->nurse->id],
        ])->assertSessionHas('error');

        $this->assertSame(BookingStatus::PendingReview, $booking->fresh()->status);
    }

    public function test_a_staff_clash_is_warned_about_and_nothing_is_saved(): void
    {
        $other = $this->existingAssignment('10:00', '14:00');
        $booking = $this->confirmedBooking();

        $this->actingAs($this->admin)->from(route('admin.bookings.show', $booking))->post(route('admin.bookings.schedule', $booking), [
            'starts_at' => '09:00', 'ends_at' => '11:00', 'venue' => 'Hall', 'staff_ids' => [$this->nurse->id],
        ])->assertSessionHas('staff_conflicts', fn (array $conflicts) => $conflicts[0]['staff'] === 'Nurse Abena' && $conflicts[0]['reference'] === $other->reference);

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertCount(0, $booking->staff()->get());

        $this->actingAs($this->admin)->get(route('admin.bookings.show', $booking))->assertSee('Staff already assigned at that time')->assertSee('Assign anyway');
    }

    public function test_the_administrator_can_assign_anyway(): void
    {
        $this->existingAssignment('10:00', '14:00');
        $booking = $this->confirmedBooking();

        $this->actingAs($this->admin)->post(route('admin.bookings.schedule', $booking), [
            'starts_at' => '09:00', 'ends_at' => '11:00', 'venue' => 'Hall', 'staff_ids' => [$this->nurse->id], 'allow_conflicts' => '1',
        ])->assertSessionHas('success');

        $this->assertSame(BookingStatus::Scheduled, $booking->fresh()->status);
        $this->actingAs($this->admin)->get(route('admin.bookings.show', $booking))->assertSee('Staff clash');
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: bool}>
     */
    public static function overlapCases(): array
    {
        return [
            'overlaps the start' => ['08:00', '10:30', true],
            'overlaps the end' => ['13:00', '15:00', true],
            'inside' => ['11:00', '12:00', true],
            'surrounds' => ['08:00', '16:00', true],
            'same times' => ['10:00', '14:00', true],
            'ends exactly when the other starts' => ['08:00', '10:00', false],
            'starts exactly when the other ends' => ['14:00', '16:00', false],
            'before' => ['07:00', '09:00', false],
            'after' => ['15:00', '17:00', false],
        ];
    }

    #[DataProvider('overlapCases')]
    public function test_overlap_detection(string $start, string $end, bool $expectConflict): void
    {
        $this->existingAssignment('10:00', '14:00');

        $conflicts = app(StaffConflictChecker::class)->conflictsFor($this->confirmedBooking(), [$this->nurse->id], $this->date, $start, $end);

        $this->assertSame($expectConflict, $conflicts->isNotEmpty());
    }

    public function test_other_days_other_staff_and_closed_bookings_are_not_conflicts(): void
    {
        $this->existingAssignment('10:00', '14:00', date: now()->addWeeks(2)->toDateString());
        $this->existingAssignment('10:00', '14:00', BookingStatus::Cancelled);
        $this->existingAssignment('10:00', '14:00', BookingStatus::Postponed);
        Booking::factory()->scheduledOn($this->date, '10:00', '14:00')->create()->staff()->attach(StaffProfile::factory()->create());

        $conflicts = app(StaffConflictChecker::class)->conflictsFor($this->confirmedBooking(), [$this->nurse->id], $this->date, '09:00', '12:00');

        $this->assertTrue($conflicts->isEmpty());
    }

    public function test_a_booking_does_not_conflict_with_itself(): void
    {
        $booking = $this->existingAssignment('10:00', '14:00');

        $this->assertTrue(app(StaffConflictChecker::class)->existingConflicts($booking->load('staff'))->isEmpty());
    }
}
