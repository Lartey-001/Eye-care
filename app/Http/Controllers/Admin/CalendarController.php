<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Month calendar of confirmed and scheduled activities (§4.4 "Scheduling").
 * Server-rendered (no JavaScript needed); ?month=YYYY-MM navigates.
 */
class CalendarController extends Controller
{
    public function __invoke(Request $request): View
    {
        Gate::authorize(Permission::ViewAnyBooking->value);

        $month = $this->requestedMonth((string) $request->query('month'));
        $gridStart = $month->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);

        $bookings = Booking::verified()
            ->withStatus(...BookingStatus::onCalendar())
            ->whereBetween('scheduled_date', [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->with(['service', 'staff'])
            ->orderBy('scheduled_date')
            ->orderByRaw('starts_at IS NULL, starts_at')
            ->get()
            ->groupBy(fn (Booking $booking) => $booking->scheduled_date->toDateString());

        $weeks = collect();
        for ($day = $gridStart; $day->lte($gridEnd); $day = $day->addWeek()) {
            $weeks->push(collect(range(0, 6))->map(fn (int $offset) => $day->addDays($offset)));
        }

        return view('admin.calendar', [
            'month' => $month,
            'weeks' => $weeks,
            'bookingsByDate' => $bookings,
            'monthBookings' => $bookings->flatten()->filter(fn (Booking $booking) => $booking->scheduled_date->isSameMonth($month)),
            'previousMonth' => $month->subMonth()->format('Y-m'),
            'nextMonth' => $month->addMonth()->format('Y-m'),
        ]);
    }

    private function requestedMonth(string $value): CarbonImmutable
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return CarbonImmutable::createFromFormat('Y-m-d', $value.'-01')->startOfDay();
        }

        return CarbonImmutable::today()->startOfMonth();
    }
}
