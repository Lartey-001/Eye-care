<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StaffProfileRequest;
use App\Models\StaffProfile;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Staff profiles used for activity assignments and reminders (§4.4 "Staff management").
 * Staff do not log in (decision D-06). Staff are deactivated rather than deleted, so history is kept.
 */
class StaffController extends Controller
{
    public function index(): View
    {
        Gate::authorize(Permission::ManageStaff->value);

        $staff = StaffProfile::query()
            ->withCount(['bookings as upcoming_count' => fn ($query) => $query
                ->withStatus(...BookingStatus::onCalendar())
                ->whereDate('scheduled_date', '>=', today())])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('admin.staff.index', ['staff' => $staff]);
    }

    public function create(): View
    {
        Gate::authorize(Permission::ManageStaff->value);

        return view('admin.staff.form', ['staff' => new StaffProfile]);
    }

    public function store(StaffProfileRequest $request, AuditLogger $audit): RedirectResponse
    {
        $staff = StaffProfile::create($request->validated() + ['is_active' => true]);
        $audit->record('staff.created', $staff, [], $request->validated(), "Staff member added: {$staff->name}");

        return redirect()->route('admin.staff.index')->with('success', "{$staff->name} has been added.");
    }

    public function edit(StaffProfile $staff): View
    {
        Gate::authorize(Permission::ManageStaff->value);

        $staff->load(['bookings' => fn ($query) => $query
            ->withStatus(...BookingStatus::onCalendar())
            ->whereDate('scheduled_date', '>=', today())
            ->orderBy('scheduled_date')
            ->orderBy('starts_at')]);

        return view('admin.staff.form', ['staff' => $staff]);
    }

    public function update(StaffProfileRequest $request, StaffProfile $staff, AuditLogger $audit): RedirectResponse
    {
        $before = $staff->only(array_keys($request->validated()));
        $staff->update($request->validated());

        $changed = array_keys($staff->getChanges());
        if (array_diff($changed, ['updated_at']) !== []) {
            $audit->record('staff.updated', $staff, array_intersect_key($before, array_flip($changed)), $staff->only(array_diff($changed, ['updated_at'])), "Staff details updated: {$staff->name}");
        }

        return redirect()->route('admin.staff.index')->with('success', "{$staff->name}'s details have been updated.");
    }

    /**
     * Deactivate or reactivate. Inactive staff cannot be assigned and receive no reminders.
     */
    public function toggle(StaffProfile $staff, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize(Permission::ManageStaff->value);

        $staff->forceFill(['is_active' => ! $staff->is_active])->save();
        $audit->record($staff->is_active ? 'staff.reactivated' : 'staff.deactivated', $staff,
            ['is_active' => ! $staff->is_active], ['is_active' => $staff->is_active], "Staff member {$staff->name}");

        return redirect()->route('admin.staff.index')->with('success', $staff->is_active
            ? "{$staff->name} has been reactivated."
            : "{$staff->name} has been deactivated. Existing assignments are kept; they can no longer be assigned to new activities.");
    }
}
