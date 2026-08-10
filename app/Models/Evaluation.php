<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'internship_id', 'company_mentor_id', 'criteria', 'overall_score', 'comments', 'submitted_at',
    ];

    protected $casts = [
        'criteria' => 'array',
        'overall_score' => 'decimal:2',
        'submitted_at' => 'datetime',
    ];

    public function internship(): BelongsTo
    {
        return $this->belongsTo(Internship::class);
    }

    public function companyMentor(): BelongsTo
    {
        return $this->belongsTo(CompanyMentor::class);
    }
}