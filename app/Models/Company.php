<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'industry',
        'email',
        'phone',
        'address',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function internships(): HasMany
    {
        return $this->hasMany(Internship::class);
    }

    public function mentors(): HasMany
    {
        return $this->hasMany(CompanyMentor::class);
    }
}