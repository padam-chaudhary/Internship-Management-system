<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacultySupervisorAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'internship_id', 'faculty_supervisor_id', 'assigned_by', 'assigned_at', 'unassigned_at',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'unassigned_at' => 'datetime',
    ];

    public function internship(): BelongsTo
    {
        return $this->belongsTo(Internship::class);
    }

    public function facultySupervisor(): BelongsTo
    {
        return $this->belongsTo(FacultySupervisor::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}