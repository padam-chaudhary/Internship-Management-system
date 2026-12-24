<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'source',
        'student_code',
        'name',
        'email',
        'avatar_path',
        'cohort_id',
        'faculty_supervisor_id',
        'company_mentor_name',
        'job_portal_student_id',
        'program',
        'batch_year',
        'address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function internships(): HasMany
    {
        return $this->hasMany(Internship::class);
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function facultySupervisor(): BelongsTo
    {
        return $this->belongsTo(FacultySupervisor::class, 'faculty_supervisor_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function currentInternship()
    {
        return $this->internships()->latest('start_date')->first();
    }

    public function isJobPortalSourced(): bool
    {
        return $this->source === 'job_portal';
    }

    public function isExternal(): bool
    {
        return $this->source === 'external';
    }
}