<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aligns `internships` with docs/database.md:
 *  - status enum  PENDING/ACTIVE/COMPLETED/TERMINATED  ->  pending_assignment,
 *    in_progress, pending_verification, disputed, completed, terminated
 *  - adds the columns the app already reads/writes but no migration created
 *    (disputed_at, dispute_reason) plus completed_at / mentor_verified_by /
 *    completion_recommended_at / created_by.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Widen status to a plain string (portable across MySQL + SQLite), then remap data.
        Schema::table('internships', function (Blueprint $table) {
            $table->string('status', 30)->default('pending_assignment')->change();
        });

        // PENDING meant "waiting for mentor verification" in the old app.
        DB::table('internships')->where('status', 'PENDING')->update(['status' => 'pending_verification']);
        DB::table('internships')->where('status', 'ACTIVE')->update(['status' => 'in_progress']);
        DB::table('internships')->where('status', 'COMPLETED')->update(['status' => 'completed']);
        DB::table('internships')->where('status', 'TERMINATED')->update(['status' => 'terminated']);

        // 2. Missing columns.
        Schema::table('internships', function (Blueprint $table) {
            if (! Schema::hasColumn('internships', 'disputed_at')) {
                $table->timestamp('disputed_at')->nullable();
            }
            if (! Schema::hasColumn('internships', 'dispute_reason')) {
                $table->text('dispute_reason')->nullable();
            }
            if (! Schema::hasColumn('internships', 'mentor_verified_by')) {
                $table->foreignId('mentor_verified_by')->nullable()->constrained('company_mentors')->nullOnDelete();
            }
            if (! Schema::hasColumn('internships', 'completion_recommended_at')) {
                $table->timestamp('completion_recommended_at')->nullable();
            }
            if (! Schema::hasColumn('internships', 'completed_at')) {
                $table->timestamp('completed_at')->nullable();
            }
            if (! Schema::hasColumn('internships', 'created_by')) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        // Placements that were disputed under the old scheme (flag only) become `disputed`.
        DB::table('internships')->whereNotNull('disputed_at')
            ->where('status', 'pending_verification')->update(['status' => 'disputed']);
    }

    public function down(): void
    {
        DB::table('internships')->where('status', 'pending_verification')->update(['status' => 'PENDING']);
        DB::table('internships')->whereIn('status', ['pending_assignment', 'disputed'])->update(['status' => 'PENDING']);
        DB::table('internships')->where('status', 'in_progress')->update(['status' => 'ACTIVE']);
        DB::table('internships')->where('status', 'completed')->update(['status' => 'COMPLETED']);
        DB::table('internships')->where('status', 'terminated')->update(['status' => 'TERMINATED']);

        Schema::table('internships', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mentor_verified_by');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['completion_recommended_at', 'completed_at']);
        });
    }
};
