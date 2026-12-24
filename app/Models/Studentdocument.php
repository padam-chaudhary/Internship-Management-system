<?php

namespace App\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id', 'uploaded_by', 'report_id', 'file_name', 'file_path',
        'file_size_kb', 'type', 'status', 'uploaded_at',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function report()
    {
        return $this->belongsTo(Report::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function fileSizeLabel(): string
    {
        return $this->file_size_kb >= 5120
            ? round($this->file_size_kb / 1024, 1) . ' MB'
            : $this->file_size_kb . ' KB';
    }
}