<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\Permission;
use App\Exceptions\InvalidBookingTransition;
use App\Exceptions\StaffConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookingReasonRequest;
use App\Http\Requests\Admin\ConfirmBookingRequest;
use App\Http\Requests\Admin\ProposeAlternativeRequest;
use App\Http\Requests\Admin\ScheduleBookingRequest;
use App\Models\Booking;
use App\Services\BookingWorkflow;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Administrator actions that move a booking through the workflow (§4.4, §5).
 * Each action is a thin wrapper around BookingWorkflow; rule violations come back as a friendly error.
 */
class BookingActionController extends Controller
{
    public function __construct(private BookingWorkflow $workflow) {}

    public function confirm(ConfirmBookingRequest $request, Booking $booking): RedirectResponse
    {
        return $this->attempt($booking, 'Request confirmed. The requester has been notified.',
            fn () => $this->workflow->confirm($booking, $request->user(), $request->validated('agreed_date'), $request->validated('note')));
    }

    public function propose(ProposeAlternativeRequest $request, Booking $booking): RedirectResponse
    {
        return $this->attempt($booking, 'Alternative proposed. The requester has been asked to accept or decline it.',
            fn () => $this->workflow->proposeAlternative($booking, $request->user(), $request->validated()));
    }

    public function schedule(ScheduleBookingRequest $request, Booking $booking): RedirectResponse
    {
        $wasScheduled = $booking->status === BookingStatus::Scheduled;

        try {
            $this->workflow->schedule(
                $booking,
                $request->user(),
                $request->safe()->only(['starts_at', 'ends_at', 'venue']),
                array_map('intval', $request->validated('staff_ids')),
                $request->boolean('allow_conflicts'),
            );
        } catch (StaffConflictException $exception) {
            return back()
                ->withInput()
                ->with('staff_conflicts', $exception->conflicts->map(fn (array $conflict) => [
                    'staff' => $conflict['staff']->name,
                    'reference' => $conflict['booking']->reference,
                    'url' => route('admin.bookings.show', $conflict['booking']),
                    'time' => $conflict['booking']->timeRange(),
                ])->all())
                ->withFragment('action-schedule');
        } catch (InvalidBookingTransition $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.bookings.show', $booking)
            ->with('success', $wasScheduled ? 'Schedule updated. The requester has been sent the new details.' : 'Activity scheduled. The requester has been notified.');
    }

    public function changeWithReason(BookingReasonRequest $request, Booking $booking, string $action): RedirectResponse
    {
        $reason = $request->validated('reason');
        $admin = $request->user();

        [$message, $operation] = match ($action) {
            'decline' => ['Request declined. The requester has been notified.', fn () => $this->workflow->decline($booking, $admin, $reason)],
            'postpone' => ['Activity postponed. The requester has been notified.', fn () => $this->workflow->postpone($booking, $admin, $reason)],
            'cancel' => ['Booking cancelled. The requester has been notified.', fn () => $this->workflow->cancel($booking, $admin, $reason)],
            'did-not-proceed' => ['Marked as Did Not Proceed. The requester has been notified.', fn () => $this->workflow->markDidNotProceed($booking, $admin, $reason)],
        };

        return $this->attempt($booking, $message, $operation);
    }

    public function complete(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize(Permission::CompleteBooking->value);

        return $this->attempt($booking, 'Activity marked as completed. A thank-you email has been sent.',
            fn () => $this->workflow->complete($booking, $request->user()));
    }

    private function attempt(Booking $booking, string $successMessage, Closure $operation): RedirectResponse
    {
        abort_unless($booking->isVerified(), 404);

        try {
            $operation();
        } catch (InvalidBookingTransition $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.bookings.show', $booking)->with('success', $successMessage);
    }
}
