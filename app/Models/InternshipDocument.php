<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternshipDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'internship_id', 'uploaded_by_user_id', 'uploaded_by_role', 'document_type',
        'file_name', 'storage_path', 'mime_type', 'file_size',
        'is_verified', 'verified_by', 'verified_at',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'file_size' => 'integer',
    ];

    public const MENTOR_ONLY_TYPES = ['completion_certificate', 'company_evaluation_report', 'other_company_document'];
    public const STUDENT_ONLY_TYPES = ['weekly_report_attachment', 'other_student_document'];

    public function internship(): BelongsTo
    {
        return $this->belongsTo(Internship::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    /** Server-side guard mirrored from DocumentUploadPolicy (see security.md §12). */
    public static function typeAllowedForRole(string $type, string $role): bool
    {
        return match ($role) {
            'company_mentor' => in_array($type, self::MENTOR_ONLY_TYPES, true),
            'student' => in_array($type, self::STUDENT_ONLY_TYPES, true),
            default => false,
        };
    }
}