<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Account security page for administrators: two-factor setup, confirmation and recovery codes.
 *
 * The state-changing requests go to Fortify's own routes (enable, confirm, regenerate codes);
 * this controller only renders the page for the current step.
 */
class SecurityController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('admin.security', [
            'user' => $user,
            'pendingConfirmation' => $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null,
            'isEnabled' => $user->hasConfirmedTwoFactor(),
            'showRecoveryCodes' => in_array(session('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true),
        ]);
    }
}
