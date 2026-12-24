<?php

namespace App\Notifications;

use App\Models\Internship;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class MentorVerification extends Notification
{
    public $type = 'mentor_verification';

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
            'title' => 'Mentor Verification Required',
            'body' => "Please verify that {$this->internship->student?->name} is working at {$this->internship->company?->name}.",
            'related_url' => route('mentor.verify.index'),
        ];
    }

    public function toArray($request): array
    {
        return [];
    }
}