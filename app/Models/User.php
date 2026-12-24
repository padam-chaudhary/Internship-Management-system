<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;

// class User extends Authenticatable implements MustVerifyEmail
class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'profile_photo_path',
        'avatar_path',
        'deactivation_requested_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /**
     * Profile row when this user is a Faculty Supervisor.
     * Populated only if a matching faculty_supervisors.user_id row exists.
     */
    public function facultySupervisorProfile(): HasOne
    {
        return $this->hasOne(FacultySupervisor::class);
    }

    /**
     * Profile row when this user is a Company Mentor.
     * Populated only if a matching company_mentors.user_id row exists.
     */
    public function companyMentorProfile(): HasOne
    {
        return $this->hasOne(CompanyMentor::class);
    }

    public function internships(): HasManyThrough
    {
        return $this->hasManyThrough(
            Internship::class,
            Student::class,
            'user_id',
            'student_id',
            'id',
            'id'
        );
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function notifications(): MorphMany
    {
        return $this->morphMany(Notification::class, 'notifiable')->latest();
    }

    public function unreadNotifications(): MorphMany
    {
        return $this->notifications()->whereNull('read_at');
    }
}