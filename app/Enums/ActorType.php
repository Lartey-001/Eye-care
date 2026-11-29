<?php

namespace App\Enums;

/**
 * Who caused a recorded change (booking history, audit trail).
 */
enum ActorType: string
{
    case Admin = 'admin';
    case Client = 'client';
    case Guest = 'guest';
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Client => 'Client',
            self::Guest => 'Requester',
            self::System => 'System',
        };
    }
}
