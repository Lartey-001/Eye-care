<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ScreeningOutcomeRequest;
use App\Models\Booking;
use App\Models\ScreeningOutcome;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Records or corrects the aggregate figures of a completed activity (§4.4 "Screening outcomes", D-12).
 */
class ScreeningOutcomeController extends Controller
{
    public function store(ScreeningOutcomeRequest $request, Booking $booking, AuditLogger $audit): RedirectResponse
    {
        abort_unless($booking->isVerified(), 404);

        if ($booking->status !== BookingStatus::Completed) {
            return back()->withInput()->with('error', 'Screening figures can only be recorded for a completed activity.');
        }

        $data = $request->validated();

        DB::transaction(function () use ($booking, $data, $request, $audit): void {
            $outcome = $booking->screeningOutcome()->lockForUpdate()->first() ?? new ScreeningOutcome;
            $before = $outcome->exists ? $outcome->only(['people_screened', 'referrals_made', 'notes']) : [];

            $outcome->fill($data);
            $outcome->booking()->associate($booking);
            $outcome->forceFill(['recorded_by' => $request->user()->id])->save();

            $audit->record($before === [] ? 'outcome.recorded' : 'outcome.updated', $booking, $before,
                $outcome->only(['people_screened', 'referrals_made', 'notes']), "Screening figures for {$booking->reference}");
        });

        return redirect()->route('admin.bookings.show', $booking)->with('success', 'Screening figures saved.');
    }
}
