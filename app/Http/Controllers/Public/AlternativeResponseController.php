<?php

namespace App\Http\Controllers\Public;

use App\Exceptions\InvalidBookingTransition;
use App\Http\Controllers\Controller;
use App\Models\BookingAlternative;
use App\Services\BookingWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * The requester's answer to a proposed alternative, reached from the signed link in their email
 * (or from "Track a request"). Opening the link only shows the proposal; accepting or declining needs
 * a button press (POST), so email scanners that pre-open links cannot answer on the requester's behalf.
 */
class AlternativeResponseController extends Controller
{
    public function __construct(private BookingWorkflow $workflow) {}

    public function show(Request $request, BookingAlternative $alternative): View
    {
        $alternative->load('booking.service');

        // The buttons expire together with the link that was opened. A DateTime is required here:
        // temporarySignedRoute() treats a plain integer as "seconds from now", not as a timestamp.
        $expires = Carbon::createFromTimestamp((int) $request->query('expires'));

        return view('public.booking.alternative', [
            'alternative' => $alternative,
            'booking' => $alternative->booking,
            'acceptUrl' => URL::temporarySignedRoute('booking.alternative.accept', $expires, ['alternative' => $alternative]),
            'declineUrl' => URL::temporarySignedRoute('booking.alternative.decline', $expires, ['alternative' => $alternative]),
            'outcome' => null,
        ]);
    }

    public function accept(BookingAlternative $alternative): View
    {
        return $this->respond($alternative, fn () => $this->workflow->acceptAlternative($alternative), 'accepted');
    }

    public function decline(Request $request, BookingAlternative $alternative): View
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:1000']])['note'] ?? null;

        return $this->respond($alternative, fn () => $this->workflow->declineAlternative($alternative, $note), 'declined');
    }

    private function respond(BookingAlternative $alternative, \Closure $operation, string $outcome): View
    {
        try {
            $operation();
        } catch (InvalidBookingTransition $exception) {
            $outcome = 'unavailable';
        }

        $alternative->refresh()->load('booking.service');

        return view('public.booking.alternative', [
            'alternative' => $alternative,
            'booking' => $alternative->booking,
            'acceptUrl' => null,
            'declineUrl' => null,
            'outcome' => $outcome,
        ]);
    }
}
