<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

/**
 * Credential check used by Fortify for every login.
 *
 * Mirrors Fortify's default behaviour (constant-time response, transparent password rehashing)
 * and additionally refuses deactivated accounts.
 */
class AuthenticateUser
{
    public function __construct(private StatefulGuard $guard) {}

    public function __invoke(Request $request): ?User
    {
        /** @var EloquentUserProvider $provider */
        $provider = $this->guard->getProvider();

        $user = (new Timebox)->call(function () use ($request, $provider): ?User {
            $user = $provider->retrieveByCredentials($request->only(Fortify::username()));

            if (! $user instanceof User || ! $provider->validateCredentials($user, ['password' => (string) $request->password])) {
                return null;
            }

            if (config('hashing.rehash_on_login', true)) {
                $provider->rehashPasswordIfRequired($user, ['password' => (string) $request->password]);
            }

            return $user;
        }, 200_000);

        if ($user !== null && ! $user->is_active) {
            throw ValidationException::withMessages([
                Fortify::username() => __('This account has been deactivated. Please contact the administrator.'),
            ]);
        }

        return $user;
    }
}
