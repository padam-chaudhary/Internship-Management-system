<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('report_id')->nullable()->constrained('reports')->nullOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->unsignedInteger('file_size_kb')->default(0);
            $table->enum('type', ['report', 'certificate', 'logs', 'other'])->default('other');
            $table->enum('status', ['needs_review', 'verified'])->default('needs_review');
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamps();

            $table->index(['status', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_documents');
    }
};