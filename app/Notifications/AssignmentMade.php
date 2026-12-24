<?php

namespace App\Notifications;

use App\Models\Internship;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class AssignmentMade extends Notification
{
    public $type = 'assignment';

    use Queueable;

    public function __construct(protected Internship $internship) {}

    public function via(User $user): array
    {
        return ['database'];
    }

    public function toDatabase(User $user): array
    {
        $cs = $this->internship->companySupervisor;
        $csn = $cs?->user ? $cs->user->name : null;
        $supervisorName = $csn ?? 'faculty supervisor';
        $studentName = $this->internship->student?->name ?? 'Student';

        return [
            'type' => $this->type,
            'title' => 'New Internship Assignment',
            'body' => "You have been assigned as {$supervisorName} for {$studentName}'s internship.",
            'related_url' => route('internship.index'),
        ];
    }

    public function toArray($request): array
    {
        return [
            //
        ];
    }
}