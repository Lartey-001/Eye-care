<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\User;

/**
 * Links guest requests to a client account with the same email address (FR-BK-11).
 *
 * Both sides must be genuinely confirmed: the booking's email (verified_at) and the account's
 * email (email_verified_at via hasConfirmedEmail()). The account-verification on/off switch is
 * deliberately ignored here, so an unconfirmed account can never claim someone else's requests.
 */
class GuestBookingLinker
{
    /**
     * Attach all verified, unowned bookings with the client's email address. Returns how many were linked.
     */
    public function linkForClient(User $client): int
    {
        if (! $client->hasConfirmedEmail() || ! $client->hasRole(UserRole::Client->value)) {
            return 0;
        }

        return Booking::query()
            ->whereNull('user_id')
            ->whereNotNull('verified_at')
            ->where('contact_email', mb_strtolower($client->email))
            ->update(['user_id' => $client->id]);
    }

    /**
     * Attach one newly verified booking to an existing confirmed client account, if there is one.
     */
    public function linkBooking(Booking $booking): bool
    {
        if ($booking->user_id !== null || ! $booking->isVerified()) {
            return false;
        }

        $client = User::role(UserRole::Client->value)
            ->where('email', mb_strtolower($booking->contact_email))
            ->whereNotNull('email_verified_at')
            ->first();

        if ($client === null) {
            return false;
        }

        $booking->forceFill(['user_id' => $client->id])->save();

        return true;
    }
}
