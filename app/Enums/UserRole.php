<?php

namespace App\Enums;

/**
 * Account roles. A staff role is intentionally absent until staff logins are approved (decision D-06).
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Client = 'client';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Client => 'Client',
        };
    }

    /**
     * Named route of the area this role lands in after signing in.
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Client => 'client.dashboard',
        };
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => Permission::cases(),
            self::Client => [],
        };
    }
}
