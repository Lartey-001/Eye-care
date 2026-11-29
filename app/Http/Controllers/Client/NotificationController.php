<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * In-portal messages about the client's bookings (§4.3). Opening the page marks the shown messages as read.
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()->paginate(20);

        $unreadOnPage = $notifications->getCollection()->filter(fn ($notification) => $notification->read_at === null);

        $view = view('client.notifications', [
            'notifications' => $notifications,
            'unreadIds' => $unreadOnPage->pluck('id')->all(),
        ]);

        $request->user()->unreadNotifications()->whereKey($unreadOnPage->pluck('id'))->update(['read_at' => now()]);

        return $view;
    }
}
