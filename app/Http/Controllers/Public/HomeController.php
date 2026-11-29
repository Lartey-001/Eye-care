<?php

namespace App\Http\Controllers\Public;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\GalleryEntry;
use App\Models\ScreeningOutcome;
use App\Models\Service;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('public.home', [
            'services' => Service::bookable()->limit(6)->get(),
            'galleryPreview' => GalleryEntry::published()->with('category')->latest('published_at')->limit(6)->get(),
            'impact' => $this->impactFigures(),
        ]);
    }

    /**
     * Aggregate figures from completed activities. Returns null until there is real data to show,
     * so the website never displays invented or zero statistics.
     *
     * @return array{activities: int, screened: int, referrals: int}|null
     */
    private function impactFigures(): ?array
    {
        $completedActivities = Booking::withStatus(BookingStatus::Completed)->count();

        if ($completedActivities === 0) {
            return null;
        }

        $totals = ScreeningOutcome::query()
            ->whereHas('booking', fn ($query) => $query->withStatus(BookingStatus::Completed))
            ->selectRaw('COALESCE(SUM(people_screened), 0) as screened, COALESCE(SUM(referrals_made), 0) as referrals')
            ->first();

        return [
            'activities' => $completedActivities,
            'screened' => (int) $totals->screened,
            'referrals' => (int) $totals->referrals,
        ];
    }
}
