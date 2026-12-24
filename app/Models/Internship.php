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
        'mentor_verified_at',
        'mentor_verified_by',
        'disputed_at',
        'dispute_reason',
        'completion_recommended_at',
        'completed_at',
        'created_by',
        'job_portal_internship_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'mentor_verified_at' => 'datetime',
        'disputed_at' => 'datetime',
        'completion_recommended_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function academicMentor(): BelongsTo
    {
        return $this->belongsTo(FacultySupervisor::class, 'academic_mentor_id');
    }

    public function companySupervisor(): BelongsTo
    {
        return $this->belongsTo(CompanyMentor::class, 'company_supervisor_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function facultyAssignments(): HasMany
    {
        return $this->hasMany(FacultySupervisorAssignment::class);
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

    public function isReadOnly(): bool
    {
        return in_array($this->status, [\App\Support\InternshipStatus::COMPLETED, \App\Support\InternshipStatus::TERMINATED], true);
    }

    public function studentProfile(): BelongsTo
    {
        // internships.student_id references students.id directly.
        return $this->belongsTo(Student::class, 'student_id');
    }
}