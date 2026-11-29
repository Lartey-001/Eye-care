<?php

namespace App\Http\Controllers\Client;

use App\Exceptions\InvalidBookingTransition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\CancelBookingRequest;
use App\Http\Requests\FeedbackRequest;
use App\Models\Booking;
use App\Services\BookingWorkflow;
use App\Services\FeedbackRecorder;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The client's own bookings (§4.3). Every action is authorised by BookingPolicy (ownership) and
 * carried out by BookingWorkflow, which re-checks the rules.
 */
class BookingController extends Controller
{
    public function __construct(private BookingWorkflow $workflow) {}

    public function index(Request $request): View
    {
        return view('client.bookings.index', [
            'bookings' => $request->user()->bookings()->with('service')->latest('created_at')->latest('id')->paginate(10),
        ]);
    }

    public function show(Booking $booking): View
    {
        Gate::authorize('view', $booking);

        $booking->load(['service', 'staff', 'statusHistories', 'pendingAlternative', 'feedback']);

        return view('client.bookings.show', ['booking' => $booking]);
    }

    public function accept(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('respond', $booking);

        return $this->attempt($booking, 'Thank you. You have accepted the proposal and your booking is confirmed.',
            fn () => $this->workflow->acceptAlternative($booking->pendingAlternative()->firstOrFail(), $request->user()));
    }

    public function decline(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('respond', $booking);
        $note = $request->validate(['note' => ['nullable', 'string', 'max:1000']])['note'] ?? null;

        return $this->attempt($booking, 'You have declined the proposal. Our team will review your request again and be in touch.',
            fn () => $this->workflow->declineAlternative($booking->pendingAlternative()->firstOrFail(), $note, $request->user()));
    }

    public function cancel(CancelBookingRequest $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        return $this->attempt($booking, 'Your booking has been cancelled. We have let our team know.',
            fn () => $this->workflow->cancelByClient($booking, $request->user(), $request->validated('reason')));
    }

    public function feedback(FeedbackRequest $request, Booking $booking, FeedbackRecorder $recorder): RedirectResponse
    {
        Gate::authorize('giveFeedback', $booking);

        return $this->attempt($booking, 'Thank you for your feedback.',
            fn () => $recorder->record($booking, $request->validated(), $request->user()));
    }

    private function attempt(Booking $booking, string $successMessage, Closure $operation): RedirectResponse
    {
        try {
            $operation();
        } catch (InvalidBookingTransition $exception) {
            return redirect()->route('client.bookings.show', $booking)->with('error', $exception->getMessage());
        }

        return redirect()->route('client.bookings.show', $booking)->with('success', $successMessage);
    }
}
