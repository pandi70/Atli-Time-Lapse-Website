<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Clears the bell for the signed-in admin. Inbox items keep their "new" status,
     * so nothing is lost; only items received after this moment ring the bell again.
     */
    public function clear(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['notifications_cleared_at' => now()])->save();

        return back()->with('status', 'Notifications cleared. Items stay marked as new in the inbox.');
    }
}
