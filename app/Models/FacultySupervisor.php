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
     * Internships this supervisor oversees. Internship has no faculty_supervisor_id
     * column — it stores academic_mentor_id pointing straight at users.id.
     * So the join is faculty_supervisors.user_id <-> internships.academic_mentor_id,
     * not the default faculty_supervisors.id <-> internships.faculty_supervisor_id.
     */
    public function internships(): HasMany
    {
        return $this->hasMany(Internship::class, 'academic_mentor_id', 'user_id');
    }

    // TODO: FacultySupervisorAssignment model not yet reviewed — paste it if you
    // still need this relation; I can't verify its columns without seeing it.
    public function assignments(): HasMany
    {
        return $this->hasMany(FacultySupervisorAssignment::class);
    }
}