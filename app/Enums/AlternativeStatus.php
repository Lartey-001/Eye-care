<?php

namespace App\Enums;

/**
 * State of an alternative date/arrangement proposed by an administrator.
 */
enum AlternativeStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Superseded = 'superseded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting response',
            self::Accepted => 'Accepted',
            self::Declined => 'Declined',
            self::Superseded => 'Replaced by a newer proposal',
        };
    }
}
