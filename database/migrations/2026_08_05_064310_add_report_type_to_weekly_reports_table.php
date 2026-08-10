<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weekly_reports', function (Blueprint $table) {
            $table->enum('report_type', ['weekly', 'final'])
                ->default('weekly')
                ->after('internship_id');

            // week_number is only meaningful for weekly reports; final reports won't have one
            $table->unsignedSmallInteger('week_number')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('weekly_reports', function (Blueprint $table) {
            $table->dropColumn('report_type');
            $table->unsignedSmallInteger('week_number')->nullable(false)->change();
        });
    }
};