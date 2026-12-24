<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Models\Internship;
use App\Models\Notification;
use App\Models\Report;
use App\Support\ReportStatus;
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

        // Mentor-specific quick stats — only computed when this user is
        // actually a company mentor, so we never fabricate numbers for
        // roles that don't have "Active Interns" / "Evaluations Due".
        $quickStats = null;

        $isMentor = (bool) ($mentor = $user->companyMentorProfile);

        if ($isMentor) {
            $baseQuery = Internship::where('company_supervisor_id', $mentor->id);
            $internshipIds = (clone $baseQuery)->pluck('id');

            $evaluatedInternshipIds = Evaluation::where('company_mentor_id', $mentor->id)
                ->pluck('internship_id');

            $quickStats = [
                'activeInterns'    => (clone $baseQuery)->where('status', \App\Support\InternshipStatus::IN_PROGRESS)->count(),
                'reportsPending'   => Report::whereIn('internship_id', $internshipIds)
                    ->where('status', ReportStatus::SUBMITTED)
                    ->count(),
                'evaluationsDue'   => (clone $baseQuery)->whereNotIn('id', $evaluatedInternshipIds)->count(),
            ];
        }

        $view = $isMentor ? 'mentor.partials.notifications' : 'notifications.index';

        return view($view, [
            'mentor'                  => $mentor,
            'unreadCount'             => $user->unreadNotifications()->count(),
            'filters'                 => ['All', 'Unread', 'Approvals', 'Deadlines'],
            'activeFilter'            => $filter,
            'todayNotifications'      => $notifications->filter(fn ($n) => $n->created_at->isToday())->values(),
            'yesterdayNotifications'  => $notifications->filter(fn ($n) => $n->created_at->isYesterday())->values(),
            'earlierNotifications'    => $notifications->filter(
                fn ($n) => ! $n->created_at->isToday() && ! $n->created_at->isYesterday()
            )->values(),
            'quickStats' => $quickStats,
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