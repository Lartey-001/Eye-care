<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('client.dashboard', [
            'user' => $user,
            // Only this client's own requests (ownership via bookings.user_id).
            'bookings' => $user->bookings()->with('service')->latest('created_at')->limit(10)->get(),
        ]);
    }
}
