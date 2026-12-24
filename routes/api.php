<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\InternshipWorkflowController;
use App\Http\Controllers\Api\JobPortalSyncController;
use App\Http\Controllers\Faculty\DashboardController as FacultyDashboardController;
use App\Http\Controllers\Mentor\MentorDashboardController;
use App\Models\Document;
use App\Models\Internship;
use App\Models\Report;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| IMS API (docs/architecture.md §15, docs/security.md §6)
|--------------------------------------------------------------------------
| Every route requires auth:sanctum and is throttled (60/min by default).
| The Job Portal service token is valid ONLY for /api/job-portal/*  (ability
| `job-portal:sync`); every other route below rejects it.
*/

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

    // --- Job Portal <-> IMS sync (Admin session, or Job Portal token with job-portal:sync)
    Route::middleware('job-portal.access')->prefix('job-portal')->name('api.job-portal.')->group(function () {
        Route::post('/sync', [JobPortalSyncController::class, 'sync'])->name('sync');
        Route::get('/sync-logs', [JobPortalSyncController::class, 'logs'])->name('logs');
        Route::post('/students/{jobPortalStudentId}/import', [JobPortalSyncController::class, 'import'])->name('import');
    });

    // --- Everything else: human users only, never the integration token
    Route::middleware('reject-integration-token')->group(function () {
        Route::get('/me', fn (\Illuminate\Http\Request $r) => \App\Http\Responses\ApiResponse::success([
            'id' => $r->user()->id,
            'name' => $r->user()->name,
            'roles' => $r->user()->getRoleNames(),
        ]))->name('api.me');
    });

    // --- User Management API (docs/architecture.md §15B) ---
    Route::middleware(['auth:sanctum', 'role:admin', 'throttle:api'])->prefix('users')->name('api.users.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\UserManagementController::class, 'index']);
        Route::post('/', [App\Http\Controllers\Admin\UserManagementController::class, 'store']);
        Route::put('/{user}', [App\Http\Controllers\Admin\UserManagementController::class, 'update']);
        Route::patch('/{user}/deactivate', [App\Http\Controllers\Admin\UserManagementController::class, 'deactivate']);
        Route::put('/{user}/roles', [App\Http\Controllers\Admin\UserManagementController::class, 'updateRoles']);
    });

    // --- REST aliases per docs/phases.md — thin, reuse existing controllers ---
    Route::middleware('role:admin')->group(function () {
        Route::get('/internships', [AdminDashboardController::class, 'internships'])->name('api.internships');
        Route::get('/companies', [AdminDashboardController::class, 'companies'])->name('api.companies');
        Route::get('/company-mentors', [AdminDashboardController::class, 'companyMentors'])->name('api.companyMentors');
        Route::patch('/internships/{internship}/status', [InternshipWorkflowController::class, 'updateStatus'])->name('api.internships.updateStatus');
    });

    Route::middleware('role:faculty_supervisor')->group(function () {
        Route::post('/internships/{internship}/feedback', [FacultyDashboardController::class, 'storeFeedback'])->name('api.internships.feedback');
        Route::post('/internships/{internship}/recommend-completion', [FacultyDashboardController::class, 'recommendCompletion'])->name('api.internships.recommendCompletion');
    });

    Route::middleware('role:company_mentor')->group(function () {
        Route::post('/internships/{internship}/evaluations', [MentorDashboardController::class, 'submitEvaluation'])->name('api.internships.submitEvaluation');
    });

    // --- Human-user read-only aliases (never the integration token) ---
    Route::middleware('reject-integration-token')->group(function () {
        Route::get('/internships/{internship}/weekly-reports', function (Internship $internship) {
            Gate::authorize('view', $internship);

            return response()->json([
                'success' => true,
                'data' => Report::where('internship_id', $internship->id)
                    ->with('user')->latest('submitted_at')->get(),
            ]);
        })->name('api.internships.weeklyReports');

        Route::get('/internships/{internship}/documents', function (Internship $internship) {
            Gate::authorize('view', $internship);

            return response()->json([
                'success' => true,
                'data' => Document::where('internship_id', $internship->id)
                    ->with('user')->latest()->get(),
            ]);
        })->name('api.internships.documents');

        Route::get('/notifications', function () {
            return response()->json([
                'success' => true,
                'data' => Auth::user()->notifications()->latest()->limit(50)->get(),
            ]);
        })->name('api.notifications');
    });
});
