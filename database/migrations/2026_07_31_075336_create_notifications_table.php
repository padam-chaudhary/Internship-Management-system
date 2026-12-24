<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->morphs('notifiable'); // notifiable_id + notifiable_type (bigint + string), auto-indexed
            $table->enum('type', ['submission', 'deadline', 'placement', 'message', 'system', 'assignment'])->default('system');
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('related_url')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['notifiable_id', 'notifiable_type', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};