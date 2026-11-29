<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\StaffProfile;
use Illuminate\Support\Collection;

/**
 * Finds staff who would be double-booked: assigned to another Confirmed or Scheduled activity
 * on the same date whose times overlap. Activities that merely touch (one ends as the other starts)
 * do not overlap.
 */
class StaffConflictChecker
{
    /**
     * @param  iterable<int>  $staffIds
     * @return Collection<int, array{staff: StaffProfile, booking: Booking}>
     */
    public function conflictsFor(Booking $booking, iterable $staffIds, string $date, string $startsAt, string $endsAt): Collection
    {
        $staffIds = collect($staffIds)->map(fn ($id) => (int) $id)->unique()->values();

        if ($staffIds->isEmpty()) {
            return collect();
        }

        $startsAt = $this->normaliseTime($startsAt);
        $endsAt = $this->normaliseTime($endsAt);

        $overlapping = Booking::query()
            ->whereKeyNot($booking->getKey())
            ->withStatus(...BookingStatus::onCalendar())
            ->whereDate('scheduled_date', $date)
            ->whereNotNull('starts_at')
            ->whereNotNull('ends_at')
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->whereHas('staff', fn ($query) => $query->whereIn('staff_profiles.id', $staffIds))
            ->with(['staff' => fn ($query) => $query->whereIn('staff_profiles.id', $staffIds)])
            ->orderBy('starts_at')
            ->get();

        return $overlapping->flatMap(
            fn (Booking $other) => $other->staff->map(fn (StaffProfile $staff) => ['staff' => $staff, 'booking' => $other])
        )->values();
    }

    /**
     * Conflicts for the staff already assigned to a booking, using its saved schedule.
     *
     * @return Collection<int, array{staff: StaffProfile, booking: Booking}>
     */
    public function existingConflicts(Booking $booking): Collection
    {
        if (! $booking->scheduled_date || ! $booking->starts_at || ! $booking->ends_at || ! in_array($booking->status, BookingStatus::onCalendar(), true)) {
            return collect();
        }

        return $this->conflictsFor(
            $booking,
            $booking->staff->pluck('id'),
            $booking->scheduled_date->toDateString(),
            $booking->starts_at,
            $booking->ends_at,
        );
    }

    private function normaliseTime(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : $time;
    }
}
