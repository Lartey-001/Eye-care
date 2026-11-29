<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use Illuminate\View\View;

/**
 * Operational overview (§4.4 "Dashboard"): pending requests, awaiting client response, confirmed,
 * scheduled and completed activities, and client totals.
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $statusCounts = Booking::verified()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $count = fn (BookingStatus $status): int => (int) ($statusCounts[$status->value] ?? 0);

        return view('admin.dashboard', [
            'totalBookings' => (int) $statusCounts->sum(),
            'pendingReview' => $count(BookingStatus::PendingReview),
            'awaitingClient' => $count(BookingStatus::AwaitingClientResponse),
            'confirmed' => $count(BookingStatus::Confirmed),
            'scheduled' => $count(BookingStatus::Scheduled),
            'completed' => $count(BookingStatus::Completed),
            'clientCount' => User::role(UserRole::Client->value)->count(),
            'latestPending' => Booking::verified()
                ->withStatus(BookingStatus::PendingReview)
                ->with('service')
                ->oldest('created_at')
                ->limit(5)
                ->get(),
            'upcoming' => Booking::verified()
                ->withStatus(...BookingStatus::onCalendar())
                ->whereBetween('scheduled_date', [today()->toDateString(), today()->addDays(13)->toDateString()])
                ->with(['service', 'staff'])
                ->orderBy('scheduled_date')
                ->orderByRaw('starts_at IS NULL, starts_at')
                ->limit(8)
                ->get(),
        ]);
    }
}
