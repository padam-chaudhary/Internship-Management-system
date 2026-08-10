<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('company_id')->nullable()->constrained('companies')->onDelete('set null');
            $table->foreignId('academic_mentor_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('company_supervisor_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('company_name')->nullable(); // Fallback if no company model entry
            $table->string('position');
            $table->string('department')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('total_weeks')->default(24);
            $table->enum('status', ['PENDING', 'ACTIVE', 'COMPLETED', 'TERMINATED'])->default('PENDING');
            $table->timestamp('mentor_verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internships');
    }
};