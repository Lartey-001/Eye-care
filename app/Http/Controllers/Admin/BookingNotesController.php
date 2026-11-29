<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Administrative notes on a booking (§6.3 "Bookings … administrative notes", FR-AD-11).
 * Internal to the admin team: never shown to the requester, never included in emails or exports.
 */
class BookingNotesController extends Controller
{
    public function __invoke(Request $request, Booking $booking, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize(Permission::UpdateBooking->value);
        abort_unless($booking->isVerified(), 404);

        $data = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $before = $booking->admin_notes;
        $notes = trim((string) ($data['admin_notes'] ?? '')) ?: null;

        if ($before === $notes) {
            return back()->with('success', 'No changes to the administrative notes.');
        }

        $booking->admin_notes = $notes;
        $booking->save();

        // The note text itself is not copied into the audit log, which is kept permanently.
        $audit->record('booking.admin_notes_updated', $booking, [], [], "Administrative notes updated on {$booking->reference}");

        return back()->with('success', 'Administrative notes saved.');
    }
}
