<?php

namespace App\Notifications;

use App\Models\Internship;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class MentorDispute extends Notification
{
    public $type = 'mentor_dispute';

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
            'title' => 'Placement Under Review',
            'body' => "Your placement at {$this->internship->company?->name} was flagged by the mentor and is awaiting admin review.",
            'related_url' => route('internship.index'),
        ];
    }

    public function toArray($request): array
    {
        return [];
    }
}