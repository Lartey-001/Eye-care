<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Fortify's post-login "home" (/dashboard). Sends each user to the area for their role.
 */
class DashboardRedirectController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $role = $request->user()->primaryRole();

        abort_if($role === null, 403, __('Your account does not have access to any area yet.'));

        return redirect()->route($role->homeRoute());
    }
}
