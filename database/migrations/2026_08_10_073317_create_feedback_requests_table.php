<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internship_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete(); // student
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();  // mentor or supervisor
            $table->enum('reviewer_type', ['faculty_supervisor', 'company_mentor']);
            $table->text('message')->nullable();
            $table->enum('status', ['pending', 'fulfilled'])->default('pending');
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamps();

            $table->index(['internship_id', 'reviewer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_requests');
    }
};