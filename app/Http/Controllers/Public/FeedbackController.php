<?php

namespace App\Http\Controllers\Public;

use App\Exceptions\InvalidBookingTransition;
use App\Http\Controllers\Controller;
use App\Http\Requests\FeedbackRequest;
use App\Models\Booking;
use App\Services\FeedbackRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * Feedback through the signed link in the "activity completed" email (Q-09), for requesters without an account.
 */
class FeedbackController extends Controller
{
    public function show(Request $request, string $booking): View
    {
        $model = $this->findBooking($booking);

        return view('public.feedback', [
            'booking' => $model,
            'submitUrl' => URL::temporarySignedRoute('feedback.store', Carbon::createFromTimestamp((int) $request->query('expires')), ['booking' => $model->reference]),
            'submitted' => false,
        ]);
    }

    public function store(FeedbackRequest $request, string $booking, FeedbackRecorder $recorder): View
    {
        $model = $this->findBooking($booking);

        try {
            $recorder->record($model, $request->validated(), $model->user_id ? $model->user : null);
        } catch (InvalidBookingTransition) {
            // Already given (or no longer accepted): show the same thank-you page.
        }

        return view('public.feedback', ['booking' => $model, 'submitUrl' => null, 'submitted' => true]);
    }

    private function findBooking(string $reference): Booking
    {
        return Booking::with('service')->where('reference', $reference)->firstOrFail();
    }
}
