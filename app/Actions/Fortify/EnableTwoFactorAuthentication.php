<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication as FortifyEnableTwoFactorAuthentication;

/**
 * Replaces Fortify's action (bound in FortifyServiceProvider).
 *
 * Fortify accepts `force=1` to generate a new secret even when two-factor authentication is
 * already confirmed, and it leaves the account marked as confirmed. That would let anyone
 * holding a session and the password silently move the second factor to their own device.
 * Once two-factor authentication is confirmed, the secret can no longer be replaced this way.
 */
class EnableTwoFactorAuthentication extends FortifyEnableTwoFactorAuthentication
{
    /**
     * @param  mixed  $user
     * @param  bool  $force
     *
     * @throws AuthorizationException
     */
    public function __invoke($user, $force = false): void
    {
        if ($force === true && $user instanceof User && $user->hasConfirmedTwoFactor()) {
            throw new AuthorizationException(__('Two-factor authentication is already set up for this account.'));
        }

        parent::__invoke($user, $force);
    }
}
