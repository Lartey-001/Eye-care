<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Organisation;
use App\Models\StaffProfile;
use App\Services\StaffConflictChecker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Administrator view of booking requests. Review actions (confirm, decline, propose…) arrive in Phase 4.
 * Only email-verified requests are shown: unverified guest requests are not yet in the review queue (§4.2).
 */
class BookingController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Booking::class);

        $status = BookingStatus::tryFrom((string) $request->query('status'));
        $search = trim((string) $request->query('q'));
        // Who submitted the request: a guest (no account) or a signed-in client.
        $source = in_array($request->query('source'), ['guest', 'account'], true) ? $request->query('source') : null;

        $bookings = Booking::verified()
            ->with('service')
            ->when($status, fn (Builder $query) => $query->where('status', $status->value))
            ->when($source === 'guest', fn (Builder $query) => $query->whereNull('user_id'))
            ->when($source === 'account', fn (Builder $query) => $query->whereNotNull('user_id'))
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                    $query->where('reference', 'like', $like)
                        ->orWhere('contact_name', 'like', $like)
                        ->orWhere('contact_email', 'like', $like)
                        ->orWhere('organisation_name', 'like', $like)
                        ->orWhere('location', 'like', $like);
                });
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'statuses' => BookingStatus::cases(),
            'activeStatus' => $status,
            'search' => $search,
            'source' => $source,
            'statusCounts' => Booking::verified()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Request $request, Booking $booking, StaffConflictChecker $conflicts): View
    {
        Gate::authorize('view', $booking);

        abort_unless($booking->isVerified(), 404);

        $booking->load([
            'service', 'user', 'organisation', 'staff', 'pendingAlternative', 'screeningOutcome.recorder', 'feedback',
            'statusHistories.changedBy',
            'alternatives.proposer',
            'notificationLogs' => fn ($query) => $query->latest('id'),
        ]);

        $user = $request->user();
        $status = $booking->status;

        return view('admin.bookings.show', [
            'booking' => $booking,
            'activeStaff' => StaffProfile::active()->orderBy('name')->get(),
            'existingConflicts' => $conflicts->existingConflicts($booking),
            'actions' => [
                'confirm' => $status === BookingStatus::PendingReview && $user->can(Permission::ReviewBooking->value),
                'propose' => $status->acceptsProposals() && $user->can(Permission::ReviewBooking->value),
                'schedule' => in_array($status, [BookingStatus::Confirmed, BookingStatus::Scheduled], true)
                    && $user->can(Permission::ScheduleBooking->value) && $user->can(Permission::AssignStaff->value),
                'complete' => $status->canTransitionTo(BookingStatus::Completed) && $user->can(Permission::CompleteBooking->value),
                'did-not-proceed' => $status->canTransitionTo(BookingStatus::DidNotProceed) && $user->can(Permission::CompleteBooking->value),
                'postpone' => $status->canTransitionTo(BookingStatus::Postponed) && $user->can(Permission::UpdateBooking->value),
                'decline' => $status->canTransitionTo(BookingStatus::Declined) && $user->can(Permission::ReviewBooking->value),
                'cancel' => $status->canTransitionTo(BookingStatus::Cancelled) && $user->can(Permission::UpdateBooking->value),
            ],
            'activityDateReached' => $booking->scheduled_date !== null && ! $booking->scheduled_date->isFuture(),
            'canRecordOutcome' => $user->can(Permission::RecordOutcomes->value),
            'organisationOptions' => $user->can(Permission::ManageOrganisations->value)
                ? Organisation::orderBy('name')->pluck('name', 'id')->all()
                : null,
        ]);
    }
}
