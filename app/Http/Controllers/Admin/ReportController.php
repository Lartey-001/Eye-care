<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\BookingReport;
use App\Services\CsvWriter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reports with CSV export (§4.4 "Reports", decision D-14).
 */
class ReportController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize(Permission::ViewReports->value);

        $report = $this->report($request);

        return view('admin.reports.index', [
            'report' => $report,
            'totals' => $report->totals(),
            'byStatus' => $report->byStatus(),
            'byType' => $report->byRequestType(),
            'byService' => $report->byService(),
            'byMonth' => $report->byMonth(),
        ]);
    }

    public function export(Request $request, string $type, CsvWriter $csv, AuditLogger $audit): StreamedResponse
    {
        Gate::authorize(Permission::ViewReports->value);

        $report = $this->report($request);
        $period = $report->from->toDateString().'-to-'.$report->to->toDateString();

        $audit->record('report.exported', null, [], ['type' => $type, 'from' => $report->from->toDateString(), 'to' => $report->to->toDateString()],
            "Report exported: {$type} ({$report->from->toDateString()} to {$report->to->toDateString()})");

        if ($type === 'summary') {
            return $csv->download("eye-care-summary-{$period}.csv", ['Section', 'Measure', 'Value'], $report->summaryRows());
        }

        return $csv->download("eye-care-bookings-{$period}.csv", BookingReport::BOOKING_COLUMNS, $report->bookingRows());
    }

    private function report(Request $request): BookingReport
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);

        $to = isset($data['to']) ? CarbonImmutable::parse($data['to']) : CarbonImmutable::today();
        $from = isset($data['from']) ? CarbonImmutable::parse($data['from']) : $to->subMonths(11)->startOfMonth();

        // Keep the monthly chart readable and the queries bounded.
        if ($from->diffInYears($to) > 5) {
            throw ValidationException::withMessages(['from' => 'Choose a period of five years or less.']);
        }

        return new BookingReport($from, $to);
    }
}
