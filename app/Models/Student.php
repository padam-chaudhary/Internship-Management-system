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
        'cohort_id',
        'faculty_supervisor_id',
        'job_portal_student_id',
        'student_id_number',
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