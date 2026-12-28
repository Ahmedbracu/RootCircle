<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Display the authenticated user's notifications feed.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $tab  = $request->input('tab', 'all'); // all | unread

        $query = $user->appNotifications()->latest();

        if ($tab === 'unread') {
            $query->whereNull('read_at');
        } else {
            $tab = 'all';
        }

        $notifications = $query->paginate(20)->withQueryString();

        $counts = [
            'all'    => $user->appNotifications()->count(),
            'unread' => $user->appNotifications()->whereNull('read_at')->count(),
            'read'   => $user->appNotifications()->whereNotNull('read_at')->count(),
        ];

        return view('notifications.index', compact('notifications', 'tab', 'counts'));
    }

    /**
     * Mark a single notification as read.
     */
    public function markRead(AppNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403);
        }

        $notification->markAsRead();

        return back()->with('success', 'Notification marked as read.');
    }

    /**
     * Mark a single notification as read and navigate to its target URL.
     */
    public function visit(AppNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403);
        }

        $notification->markAsRead();

        $url = $notification->targetUrl();
        if ($url && (str_starts_with($url, '/') || str_starts_with($url, url('/')))) {
            return redirect($url);
        }

        return redirect()->route('notifications.index');
    }

    /**
     * Mark all unread notifications for the authenticated user as read.
     */
    public function markAllRead(): RedirectResponse
    {
        Auth::user()->appNotifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    /**
     * Delete a single notification (owner only).
     */
    public function destroy(AppNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403);
        }

        $notification->delete();

        return back()->with('success', 'Notification removed.');
    }

    /**
     * Delete all read notifications for the authenticated user.
     */
    public function clearRead(): RedirectResponse
    {
        Auth::user()->appNotifications()
            ->whereNotNull('read_at')
            ->delete();

        return back()->with('success', 'Cleared all read notifications.');
    }
}
