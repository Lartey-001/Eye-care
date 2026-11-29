<?php

namespace App\Http\Controllers\Public;

use App\Enums\RequestType;
use App\Enums\VerificationResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingRequestService;
use App\Services\TurnstileVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The public "Book a screening" journey (§4.2): form, submission, confirmation and guest email verification.
 */
class BookingRequestController extends Controller
{
    public function __construct(private BookingRequestService $bookings) {}

    public function create(Request $request, TurnstileVerifier $turnstile): View
    {
        $user = $request->user();
        $client = $user instanceof User && $user->isClient() ? $user : null;

        return view('public.booking.create', [
            'requestTypes' => RequestType::cases(),
            'services' => Service::bookable()->get(),
            'selectedService' => Service::bookable()->where('slug', (string) $request->query('service'))->value('id'),
            'client' => $client,
            'turnstileSiteKey' => $turnstile->isEnabled() ? $turnstile->siteKey() : null,
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $user = $request->user();
        $client = $user instanceof User && $user->isClient() ? $user : null;

        $data = $request->validated();
        $fingerprint = $this->fingerprint($data);

        // The same request sent again from this browser (double click, refresh, back button): show the first one
        // instead of creating a duplicate. Only this session's own request is ever shown, so nothing about other
        // people's requests can be discovered this way.
        $previous = $request->session()->get('booking.last_submission');
        if (is_array($previous)
            && hash_equals((string) ($previous['fingerprint'] ?? ''), $fingerprint)
            && now()->getTimestamp() - (int) ($previous['at'] ?? 0) <= 60 * (int) config('eyecare.booking.duplicate_window_minutes')
            && Booking::whereKey($previous['booking_id'] ?? null)->exists()) {
            return redirect()
                ->route('booking.confirmation')
                ->with('submitted_booking_id', $previous['booking_id'])
                ->with('duplicate_submission', true);
        }

        $booking = $this->bookings->submit($data, $client);

        $request->session()->put('booking.last_submission', [
            'fingerprint' => $fingerprint,
            'booking_id' => $booking->id,
            'at' => now()->getTimestamp(),
        ]);

        return redirect()
            ->route('booking.confirmation')
            ->with('submitted_booking_id', $booking->id);
    }

    /**
     * Identifies "the same request": the fields a person fills in, normalised (case and spacing).
     *
     * @param  array<string, mixed>  $data
     */
    private function fingerprint(array $data): string
    {
        $fields = collect(['request_type', 'service_id', 'preferred_date', 'alternative_date', 'location', 'estimated_participants', 'organisation_name', 'contact_name', 'contact_email', 'contact_phone', 'requester_notes'])
            ->mapWithKeys(fn (string $field) => [$field => mb_strtolower(trim((string) preg_replace('/\s+/', ' ', (string) ($data[$field] ?? ''))))]);

        return hash('sha256', $fields->toJson());
    }

    /**
     * Shown once, right after submitting; the booking is identified by the session, not the URL.
     */
    public function confirmation(Request $request): View|RedirectResponse
    {
        $booking = Booking::with('service')->find($request->session()->get('submitted_booking_id'));

        if ($booking === null) {
            return redirect()->route('booking.create');
        }

        return view('public.booking.confirmation', ['booking' => $booking]);
    }

    public function verify(string $booking, string $token): View
    {
        $model = Booking::where('reference', mb_strtoupper($booking))->first();

        $result = $model === null ? VerificationResult::Invalid : $this->bookings->verifyEmail($model, $token);

        return view('public.booking.verified', [
            'result' => $result,
            'booking' => $result === VerificationResult::Invalid ? null : $model,
        ]);
    }
}
