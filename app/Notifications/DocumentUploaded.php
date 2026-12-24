<?php

namespace App\Notifications;

use App\Models\Document;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class DocumentUploaded extends Notification
{
    public $type = 'document_upload';

    use Queueable;

    public function __construct(protected Document $document) {}

    public function via(User $user): array
    {
        return ['database'];
    }

    public function toDatabase(User $user): array
    {
        return [
            'type' => $this->type,
            'title' => 'Document Uploaded',
            'body' => "A new document has been uploaded.",
            'related_url' => route('documents.index'),
        ];
    }

    public function toArray($request): array
    {
        return [];
    }
}