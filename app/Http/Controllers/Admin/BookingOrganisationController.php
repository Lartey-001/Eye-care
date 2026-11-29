<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Organisation;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Link a booking to an organisation record (or remove the link), so it appears in that
 * organisation's booking history. The organisation name typed by the requester is kept unchanged.
 */
class BookingOrganisationController extends Controller
{
    public function __invoke(Request $request, Booking $booking, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize(Permission::ManageOrganisations->value);
        abort_unless($booking->isVerified(), 404);

        $data = $request->validate([
            'organisation_id' => ['nullable', 'integer', Rule::exists('organisations', 'id')->whereNull('deleted_at')],
        ]);

        $before = $booking->organisation_id;
        $organisation = isset($data['organisation_id']) ? Organisation::find($data['organisation_id']) : null;
        $booking->organisation()->associate($organisation)->save();

        if ($before !== $booking->organisation_id) {
            $audit->record('booking.organisation_linked', $booking, ['organisation_id' => $before], ['organisation_id' => $booking->organisation_id],
                $organisation ? "{$booking->reference} linked to {$organisation->name}" : "{$booking->reference} unlinked from its organisation");
        }

        return back()->with('success', $organisation ? "{$booking->reference} is now linked to {$organisation->name}." : "{$booking->reference} is no longer linked to an organisation.");
    }
}
