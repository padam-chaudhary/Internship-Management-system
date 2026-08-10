<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
 use \Illuminate\Database\Eloquent\Relations\HasMany;

class WeeklyReport extends Model
{
    use HasFactory;

    protected $fillable = [
    'internship_id',
    'report_type',
    'user_id',
    'week_number',
    'start_date',
    'end_date',
    'summary',
    'tasks_completed',
    'challenges_faced',
    'supervisor_feedback',
    'status',
    'submitted_at',
];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'submitted_at' => 'datetime',
    ];

    public function documents()
{
    return $this->hasMany(StudentDocument::class, 'weekly_report_id');
}
    public function internship(): BelongsTo
    {
        return $this->belongsTo(Internship::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}