<?php

namespace App\Notifications;

use App\Models\Internship;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class InternshipStatusChanged extends Notification
{
    public $type = 'status_changed';

    use Queueable;

    public function __construct(protected Internship $internship, protected string $newStatus) {}

    public function via(User $user): array
    {
        return ['database'];
    }

    public function toDatabase(User $user): array
    {
        $label = ucfirst(str_replace('_', ' ', $this->newStatus));

        return [
            'type' => $this->type,
            'title' => 'Internship Status Changed',
            'body' => "The internship of {$this->internship->student?->name} is now {$label}.",
            'related_url' => route('internship.index'),
        ];
    }

    public function toArray($request): array
    {
        return [];
    }
}