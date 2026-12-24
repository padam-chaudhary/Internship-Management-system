<?php

namespace App\Notifications;

use App\Models\Internship;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class FacultyFeedbackGiven extends Notification
{
    public $type = 'faculty_feedback';

    use Queueable;

    public function __construct(protected Internship $internship) {}

    public function via(User $user): array
    {
        return ['database'];
    }

    public function toDatabase(User $user): array
    {
        return [
            'type' => $this->type,
            'title' => 'New Faculty Feedback',
            'body' => Auth::user()->name . ' left feedback on your internship.',
            'related_url' => route('feedback.index'),
        ];
    }

    public function toArray($request): array
    {
        return [];
    }
}