{{-- Save as: database/migrations/2026_08_04_071421_add_source_to_students_table.php --}}
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add columns database.md requires that don't exist yet.
        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'source')) {
                $table->string('source', 50)->nullable()->after('user_id');
            }
            if (!Schema::hasColumn('students', 'job_portal_student_id')) {
                $table->string('job_portal_student_id')->nullable()->unique()->after('source');
            }
            if (!Schema::hasColumn('students', 'student_id_number')) {
                $table->string('student_id_number', 50)->nullable()->unique()->after('student_code');
            }
            if (!Schema::hasColumn('students', 'program')) {
                $table->string('program', 150)->nullable()->after('student_id_number');
            }
            if (!Schema::hasColumn('students', 'batch_year')) {
                $table->year('batch_year')->nullable()->after('cohort_id');
            }
            if (!Schema::hasColumn('students', 'address')) {
                $table->string('address', 255)->nullable()->after('batch_year');
            }
        });

        // 2. Drop columns that duplicate data already on users / company_mentors.
        Schema::table('students', function (Blueprint $table) {
            foreach (['name', 'email', 'avatar_path', 'company_mentor_name'] as $col) {
                if (Schema::hasColumn('students', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            foreach (['job_portal_student_id', 'student_id_number', 'program', 'batch_year', 'address'] as $col) {
                if (Schema::hasColumn('students', $col)) {
                    $table->dropColumn($col);
                }
            }
            if (!Schema::hasColumn('students', 'name')) {
                $table->string('name')->nullable();
            }
            if (!Schema::hasColumn('students', 'email')) {
                $table->string('email')->nullable();
            }
            if (!Schema::hasColumn('students', 'avatar_path')) {
                $table->string('avatar_path')->nullable();
            }
            if (!Schema::hasColumn('students', 'company_mentor_name')) {
                $table->string('company_mentor_name')->nullable();
            }
        });
    }
};