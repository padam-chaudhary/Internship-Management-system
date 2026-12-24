<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FacultySupervisor extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'department', 'designation'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Internships this supervisor oversees.
     * internships.academic_mentor_id references faculty_supervisors.id.
     */
    public function internships(): HasMany
    {
        return $this->hasMany(Internship::class, 'academic_mentor_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(FacultySupervisorAssignment::class);
    }
}