<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication as FortifyDisableTwoFactorAuthentication;

/**
 * Replaces Fortify's action (bound in FortifyServiceProvider) so that administrators,
 * for whom two-factor authentication is mandatory (§3, §7), cannot switch it off
 * through Fortify's DELETE /user/two-factor-authentication endpoint.
 */
class DisableTwoFactorAuthentication extends FortifyDisableTwoFactorAuthentication
{
    /**
     * @param  mixed  $user
     *
     * @throws AuthorizationException
     */
    public function __invoke($user): void
    {
        if ($user instanceof User && $user->isAdmin()) {
            throw new AuthorizationException(__('Two-factor authentication is required for administrator accounts and cannot be disabled.'));
        }

        parent::__invoke($user);
    }
}
