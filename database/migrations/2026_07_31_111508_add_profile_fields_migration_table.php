<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('avatar_path')->nullable()->after('phone');
            // A request, not a real toggle — see DashboardController::requestDeactivation().
            // Deliberately not an `is_active` boolean: flipping that on your own
            // account mid-session would lock you out with no review step.
            $table->timestamp('deactivation_requested_at')->nullable()->after('avatar_path');
        });

        Schema::table('faculty_supervisors', function (Blueprint $table) {
            $table->string('employee_id', 50)->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'avatar_path', 'deactivation_requested_at']);
        });

        Schema::table('faculty_supervisors', function (Blueprint $table) {
            $table->dropColumn('employee_id');
        });
    }
};