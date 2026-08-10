<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobPortalSyncLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_portal_student_id', 'sync_status', 'response_payload',
        'error_message', 'synced_by', 'synced_at',
    ];

    protected $casts = [
        'response_payload' => 'array',
        'synced_at' => 'datetime',
    ];

    public function syncedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'synced_by');
    }
}