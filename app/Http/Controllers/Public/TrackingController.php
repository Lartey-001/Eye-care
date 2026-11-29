<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\TrackBookingRequest;
use App\Models\Booking;
use App\Services\BookingRequestService;
use Illuminate\View\View;

/**
 * "Track a request" without signing in (§4.1). Requires both the reference and the email address;
 * a mismatch gives the same answer as an unknown reference, so neither can be probed on its own.
 */
class TrackingController extends Controller
{
    public function show(): View
    {
        return view('public.track');
    }

    public function lookup(TrackBookingRequest $request): View
    {
        return view('public.track', [
            'booking' => $this->find($request),
            'searched' => true,
        ]);
    }

    /**
     * Send a new email-confirmation link for a request that has not been confirmed yet. Needs the same
     * reference + email pair as tracking, and the link only ever goes to the email address on the request.
     */
    public function resendConfirmation(TrackBookingRequest $request, BookingRequestService $bookings): View
    {
        $booking = $this->find($request);

        $resent = null;
        if ($booking !== null && ! $booking->isVerified()) {
            $resent = $bookings->resendVerification($booking);
        }

        return view('public.track', [
            'booking' => $booking,
            'searched' => true,
            'resent' => $resent,
        ]);
    }

    private function find(TrackBookingRequest $request): ?Booking
    {
        return Booking::query()
            ->with(['service', 'statusHistories', 'pendingAlternative'])
            ->where('reference', $request->validated('reference'))
            ->where('contact_email', $request->validated('email'))
            ->first();
    }
}
