<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('student_code')->unique()->nullable(); // e.g. CS-2024-0941
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('avatar_path')->nullable();
            $table->foreignId('cohort_id')->nullable()->constrained('cohorts')->nullOnDelete();
            $table->foreignId('faculty_supervisor_id')->nullable()->constrained('faculty_supervisors')->nullOnDelete();
            $table->string('company_mentor_name')->nullable();

            // --- Added: Job Portal integration / academic profile fields ---
            $table->string('source', 30)->default('manual');           // e.g. 'manual', 'job_portal'
            $table->string('job_portal_student_id')->nullable()->unique(); // idempotency key for sync
            $table->string('program')->nullable();                     // e.g. "BCA"
            $table->year('batch_year')->nullable();
            $table->string('address')->nullable();

            $table->timestamps();

            $table->index(['faculty_supervisor_id', 'cohort_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};