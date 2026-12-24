<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internship_id')->constrained('internships')->onDelete('cascade');
            $table->string('report_type')->default('weekly');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->integer('week_number')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->text('summary');
            $table->text('tasks_completed')->nullable();
            $table->text('challenges_faced')->nullable();
            $table->text('supervisor_feedback')->nullable();
            $table->string('status', 30)->default('submitted'); // submitted | APPROVED | NEEDS_REVISION | REJECTED
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            // One report per week per internship (final reports have a NULL week and are unaffected).
            $table->unique(['internship_id', 'report_type', 'week_number'], 'reports_internship_type_week_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};