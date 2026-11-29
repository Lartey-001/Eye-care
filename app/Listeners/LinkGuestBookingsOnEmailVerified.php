<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\GuestBookingLinker;
use Illuminate\Auth\Events\Verified;

/**
 * When a client confirms their account email, earlier verified guest requests with that address
 * become visible in their portal (FR-BK-11).
 */
class LinkGuestBookingsOnEmailVerified
{
    public function __construct(private GuestBookingLinker $linker) {}

    public function handle(Verified $event): void
    {
        if ($event->user instanceof User) {
            $this->linker->linkForClient($event->user);
        }
    }
}
