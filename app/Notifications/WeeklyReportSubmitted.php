<?php

namespace App\Notifications;

use App\Models\Report;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class WeeklyReportSubmitted extends Notification
{
    public static $type = 'submission';

    use Queueable;

    public function __construct(protected Report $report) {}

    public function via(User $user): array
    {
        return ['database'];
    }

    public function toDatabase(User $user): array
    {
        return [
            'type' => $this->type,
            'title' => 'Weekly Report Submitted',
            'body' => "A new weekly report has been submitted for review.",
            'related_url' => route('reports.show', $this->report->id),
        ];
    }

    public function toArray($request): array
    {
        return [];
    }
}