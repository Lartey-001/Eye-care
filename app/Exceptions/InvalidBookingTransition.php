<?php

namespace App\Exceptions;

use App\Enums\BookingStatus;
use DomainException;

/**
 * A booking status change that the workflow rules (§5) do not allow.
 * The message is written for administrators and requesters and is safe to display.
 */
class InvalidBookingTransition extends DomainException
{
    public static function notAllowed(BookingStatus $from, BookingStatus $to): self
    {
        return new self("A booking that is {$from->label()} cannot be changed to {$to->label()}.");
    }

    public static function reasonRequired(BookingStatus $to): self
    {
        return new self("A reason is required to mark a booking as {$to->label()}.");
    }

    public static function because(string $message): self
    {
        return new self($message);
    }
}
