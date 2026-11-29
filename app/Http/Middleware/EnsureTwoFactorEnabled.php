<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Administrators must have confirmed two-factor authentication before using the admin portal
 * (client review document §3 and §7). Until then they are sent to the security page to set it up.
 */
class EnsureTwoFactorEnabled
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->hasConfirmedTwoFactor()) {
            return redirect()->route('admin.security.show')
                ->with('warning', __('Set up two-factor authentication to continue to the administration portal.'));
        }

        return $next($request);
    }
}
