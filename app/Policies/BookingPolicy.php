<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Enums\Permission;
use App\Models\Booking;
use App\Models\User;

/**
 * Who may see and act on a booking: staff with the booking permission, or the client who owns it (§3, BR-08).
 * Requester actions are limited to the owner; the workflow re-checks the rules on the locked row.
 */
class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ViewAnyBooking->value);
    }

    public function view(User $user, Booking $booking): bool
    {
        if ($user->can(Permission::ViewAnyBooking->value)) {
            return true;
        }

        return $this->owns($user, $booking);
    }

    /**
     * Accept or decline a proposed alternative from the client portal.
     */
    public function respond(User $user, Booking $booking): bool
    {
        return $this->owns($user, $booking) && $booking->status === BookingStatus::AwaitingClientResponse;
    }

    /**
     * Cancel online, within the cancellation rules (D-07).
     */
    public function cancel(User $user, Booking $booking): bool
    {
        return $this->owns($user, $booking) && $booking->clientCanCancel();
    }

    public function giveFeedback(User $user, Booking $booking): bool
    {
        return $this->owns($user, $booking) && $booking->acceptsFeedback();
    }

    private function owns(User $user, Booking $booking): bool
    {
        return $booking->user_id !== null && $booking->user_id === $user->id && $user->isClient();
    }
}
