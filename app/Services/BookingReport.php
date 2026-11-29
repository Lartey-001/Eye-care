<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\RequestType;
use App\Models\Booking;
use App\Models\Feedback;
use App\Models\ScreeningOutcome;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

/**
 * Figures for the reports page and its CSV exports (§4.4 "Reports", decision D-14).
 *
 * Two date bases are used, and the page says which applies to each figure:
 * - requests: by the date the request was received;
 * - activities, outcomes and feedback: by the date the activity took place (scheduled date).
 * Only genuine requests count (unverified guest requests are excluded, as everywhere in the admin area).
 */
class BookingReport
{
    /**
     * Columns of the bookings export, in order.
     */
    public const BOOKING_COLUMNS = ['Reference', 'Received', 'Status', 'Request type', 'Service', 'Organisation', 'Location', 'Estimated participants', 'Preferred date', 'Activity date', 'People screened', 'Referrals made', 'Feedback rating'];

    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
    ) {}

    /**
     * @return Builder<Booking>
     */
    private function requestsReceived(): Builder
    {
        return Booking::query()->verified()->whereBetween('bookings.created_at', [$this->from->startOfDay(), $this->to->endOfDay()]);
    }

    /**
     * @return Builder<Booking>
     */
    private function activitiesHeld(): Builder
    {
        return Booking::query()
            ->verified()
            ->withStatus(BookingStatus::Completed)
            ->whereBetween('scheduled_date', [$this->from->toDateString(), $this->to->toDateString()]);
    }

    /**
     * @return array{requests: int, participants_estimated: int, activities_completed: int, people_screened: int, referrals_made: int, feedback_count: int, average_rating: float|null}
     */
    public function totals(): array
    {
        $completedIds = $this->activitiesHeld()->select('id');
        $outcomes = ScreeningOutcome::whereIn('booking_id', $completedIds)
            ->selectRaw('coalesce(sum(people_screened), 0) as screened, coalesce(sum(referrals_made), 0) as referrals')
            ->toBase()
            ->first();
        $feedback = Feedback::whereIn('booking_id', $this->activitiesHeld()->select('id'))
            ->selectRaw('count(*) as total, avg(rating) as average')
            ->toBase()
            ->first();

        return [
            'requests' => $this->requestsReceived()->count(),
            'participants_estimated' => (int) $this->requestsReceived()->sum('estimated_participants'),
            'activities_completed' => $this->activitiesHeld()->count(),
            'people_screened' => (int) $outcomes->screened,
            'referrals_made' => (int) $outcomes->referrals,
            'feedback_count' => (int) $feedback->total,
            'average_rating' => $feedback->average === null ? null : round((float) $feedback->average, 1),
        ];
    }

    /**
     * Requests received, by current status, in workflow order. Statuses with no requests are included.
     *
     * @return Collection<string, int> label => count
     */
    public function byStatus(): Collection
    {
        $counts = $this->requestsReceived()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return collect(BookingStatus::cases())->mapWithKeys(fn (BookingStatus $status) => [$status->label() => (int) ($counts[$status->value] ?? 0)]);
    }

    /**
     * @return Collection<string, int> label => count, largest first, empty types omitted
     */
    public function byRequestType(): Collection
    {
        $counts = $this->requestsReceived()->toBase()->selectRaw('request_type, count(*) as total')->groupBy('request_type')->pluck('total', 'request_type');

        return collect(RequestType::cases())
            ->mapWithKeys(fn (RequestType $type) => [$type->label() => (int) ($counts[$type->value] ?? 0)])
            ->filter()
            ->sortDesc();
    }

    /**
     * @return Collection<string, int> service name => count, largest first
     */
    public function byService(): Collection
    {
        return $this->requestsReceived()
            ->join('services', 'services.id', '=', 'bookings.service_id')
            ->toBase()
            ->selectRaw('services.name as name, count(*) as total')
            ->groupBy('services.id', 'services.name')
            ->orderByDesc('total')
            ->pluck('total', 'name')
            ->map(fn ($total) => (int) $total);
    }

    /**
     * Requests received per calendar month across the whole range (months with none show 0).
     *
     * @return Collection<string, int> "Nov 2026" => count
     */
    public function byMonth(): Collection
    {
        $counts = $this->requestsReceived()->pluck('created_at')->countBy(fn ($date) => $date->format('Y-m'));

        return collect(CarbonPeriod::create($this->from->startOfMonth(), '1 month', $this->to->startOfMonth()))
            ->mapWithKeys(fn ($month) => [$month->format('M Y') => (int) ($counts[$month->format('Y-m')] ?? 0)]);
    }

    /**
     * One row per request received in the range. Contact email and phone are deliberately left out
     * (data minimisation): the export is for reporting, not for contacting people.
     *
     * @return LazyCollection<int, array<string, string|int|null>>
     */
    public function bookingRows(): LazyCollection
    {
        return $this->requestsReceived()
            ->with(['service', 'screeningOutcome', 'feedback'])
            ->orderBy('created_at')
            ->lazy(200)
            ->map(fn (Booking $booking) => [
                'Reference' => $booking->reference,
                'Received' => $booking->created_at->toDateString(),
                'Status' => $booking->status->label(),
                'Request type' => $booking->request_type->label(),
                'Service' => $booking->service?->name,
                'Organisation' => $booking->organisation_name,
                'Location' => $booking->location,
                'Estimated participants' => $booking->estimated_participants,
                'Preferred date' => $booking->preferred_date?->toDateString(),
                'Activity date' => $booking->scheduled_date?->toDateString(),
                'People screened' => $booking->screeningOutcome?->people_screened,
                'Referrals made' => $booking->screeningOutcome?->referrals_made,
                'Feedback rating' => $booking->feedback?->rating,
            ]);
    }

    /**
     * The on-screen summary as label/value rows, for the summary CSV.
     *
     * @return list<array{0: string, 1: string, 2: string|int|float|null}>
     */
    public function summaryRows(): array
    {
        $totals = $this->totals();
        $rows = [
            ['Period', 'From', $this->from->toDateString()],
            ['Period', 'To', $this->to->toDateString()],
            ['Totals', 'Requests received', $totals['requests']],
            ['Totals', 'Estimated participants (requests received)', $totals['participants_estimated']],
            ['Totals', 'Activities completed', $totals['activities_completed']],
            ['Totals', 'People screened', $totals['people_screened']],
            ['Totals', 'Referrals made', $totals['referrals_made']],
            ['Totals', 'Feedback responses', $totals['feedback_count']],
            ['Totals', 'Average rating (out of 5)', $totals['average_rating']],
        ];

        foreach (['Requests by status' => $this->byStatus(), 'Requests by type' => $this->byRequestType(), 'Requests by service' => $this->byService(), 'Requests by month' => $this->byMonth()] as $section => $values) {
            foreach ($values as $label => $count) {
                $rows[] = [$section, (string) $label, $count];
            }
        }

        return $rows;
    }
}
