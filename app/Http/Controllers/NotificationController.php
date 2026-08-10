<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user   = $request->user();
        $filter = $request->query('filter', 'All');

        $query = $user->notifications();

        match ($filter) {
            'Unread'    => $query->whereNull('read_at'),
            'Approvals' => $query->whereIn('type', ['submission', 'placement']),
            'Deadlines' => $query->where('type', 'deadline'),
            default     => null, // 'All' — no extra constraint
        };

        $notifications = $query->get();

        return view('notifications.index', [
            'unreadCount'            => $user->unreadNotifications()->count(),
            'filters'                => ['All', 'Unread', 'Approvals', 'Deadlines'],
            'activeFilter'           => $filter,
            'todayNotifications'     => $notifications->filter(fn ($n) => $n->created_at->isToday())->values(),
            'yesterdayNotifications' => $notifications->filter(fn ($n) => $n->created_at->isYesterday())->values(),
            'earlierNotifications'   => $notifications->filter(
                fn ($n) => ! $n->created_at->isToday() && ! $n->created_at->isYesterday()
            )->values(),
        ]);
    }

    public function markAsRead(Request $request, Notification $notification): RedirectResponse
    {
        abort_unless(
            $notification->notifiable_id === $request->user()->id
                && $notification->notifiable_type === get_class($request->user()),
            403
        );

        $notification->markAsRead();

        return back();
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroy(Request $request, Notification $notification): RedirectResponse
    {
        abort_unless(
            $notification->notifiable_id === $request->user()->id
                && $notification->notifiable_type === get_class($request->user()),
            403
        );

        $notification->delete();

        return back();
    }
}