<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Carbon\Carbon;

class Internship extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'company_id',
        'academic_mentor_id',
        'company_supervisor_id',
        'company_name',
        'position',
        'department',
        'start_date',
        'end_date',
        'total_weeks',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function academicMentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'academic_mentor_id');
    }

    public function companySupervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'company_supervisor_id');
    }

    public function weeklyReports(): HasMany
    {
        return $this->hasMany(WeeklyReport::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }

    // Dynamic Helpers
    public function getCompletionPercentageAttribute(): int
    {
        if (!$this->start_date || !$this->end_date) return 0;
        $totalDays = $this->start_date->diffInDays($this->end_date) ?: 1;
        $passedDays = $this->start_date->diffInDays(now(), false);

        if ($passedDays <= 0) return 0;
        if ($passedDays >= $totalDays) return 100;

        return (int) round(($passedDays / $totalDays) * 100);
    }

    public function getDaysRemainingAttribute(): int
    {
        if (!$this->end_date) return 0;
        $remaining = now()->diffInDays($this->end_date, false);
        return $remaining > 0 ? (int) $remaining : 0;
    }

    public function studentProfile(): HasOneThrough
{
    // internships.student_id -> users.id -> students.user_id
    return $this->hasOneThrough(
        Student::class,
        \App\Models\User::class,
        'id',        // users.id
        'user_id',   // students.user_id
        'student_id',// internships.student_id
        'id'         // users.id
    );
}
}