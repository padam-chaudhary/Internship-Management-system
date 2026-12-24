<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('job_portal_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('job_portal_student_id')->nullable(); // null for whole-sync failures (portal unreachable / bad token)
            $table->string('sync_status');
            $table->json('response_payload')->nullable();
            $table->text('error_message')->nullable();
            $table->foreignId('synced_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_portal_sync_logs');
    }
};