<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompanyMentor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'company_id', 'designation', 'work_phone', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Internships this mentor supervises.
     * internships.company_supervisor_id references company_mentors.id.
     */
    public function internships(): HasMany
    {
        return $this->hasMany(Internship::class, 'company_supervisor_id');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }
}