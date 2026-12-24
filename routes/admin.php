<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\InternshipWorkflowController;
use App\Http\Controllers\Admin\UserManagementController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Dashboard Routes
|--------------------------------------------------------------------------
| Everything the sidebar links to lives on ONE page (admin.dashboard).
| Every other route here is a JSON endpoint consumed by fetch() from the
| matching Blade partial in resources/views/admin/partials/*.blade.php —
| none of them render a view, so navigating the sidebar never reloads
| the page or leaves /admin.
|
| Add this file's contents by requiring it from routes/web.php:
|     require __DIR__.'/admin.php';
*/

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // The single SPA shell every sidebar link ultimately lives inside.
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        // ---- JSON data endpoints, one per sidebar section ----
        Route::get('/api/overview', [AdminDashboardController::class, 'overview'])->name('api.overview');
        Route::get('/api/users', [UserManagementController::class, 'index'])->name('api.users');
        Route::get('/api/students', [AdminDashboardController::class, 'students'])->name('api.students');
        Route::get('/api/internships', [AdminDashboardController::class, 'internships'])->name('api.internships');
        Route::get('/api/companies', [AdminDashboardController::class, 'companies'])->name('api.companies');
        Route::get('/api/faculty-supervisors', [AdminDashboardController::class, 'facultySupervisors'])->name('api.facultySupervisors');
        Route::get('/api/users/eligible-faculty-supervisors', [AdminDashboardController::class, 'eligibleFacultySupervisorUsers'])
            ->name('api.eligibleFacultySupervisorUsers');

        Route::post('/faculty-supervisors', [AdminDashboardController::class, 'storeFacultySupervisor'])
            ->name('facultySupervisors.store');
        Route::get('/api/company-mentors', [AdminDashboardController::class, 'companyMentors'])->name('api.companyMentors');
        Route::get('/api/weekly-reports', [AdminDashboardController::class, 'weeklyReports'])->name('api.weeklyReports');
        Route::get('/api/documents', [AdminDashboardController::class, 'documents'])->name('api.documents');
        Route::get('/api/evaluations', [AdminDashboardController::class, 'evaluations'])->name('api.evaluations');
        Route::get('/api/notifications', [AdminDashboardController::class, 'notifications'])->name('api.notifications');
        Route::get('/api/analytics', [AdminDashboardController::class, 'analytics'])->name('api.analytics');
        Route::get('/api/sync-logs', [AdminDashboardController::class, 'syncLogs'])->name('api.syncLogs');
        Route::get('/api/settings', [AdminDashboardController::class, 'settings'])->name('api.settings');
        Route::get('/api/section/{section}', [AdminDashboardController::class, 'section'])->name('api.section');

        // ---- Actions ----
        // ---- Actions ----
        Route::post('/internships', [AdminDashboardController::class, 'storeInternship'])->name('internships.store');
        Route::post('/job-portal/sync', [AdminDashboardController::class, 'triggerSync'])->name('jobportal.sync');
        Route::patch('/notifications/read-all', [AdminDashboardController::class, 'markAllNotificationsRead'])->name('notifications.readAll');
        Route::post('/settings/rotate-token', [AdminDashboardController::class, 'rotateToken'])->name('settings.rotateToken');
        Route::post('/companies', [AdminDashboardController::class, 'storeCompany'])->name('companies.store');
        Route::patch('/companies/{company}', [AdminDashboardController::class, 'updateCompany'])->name('companies.update');
        Route::post('/companies/{company}/deactivate', [AdminDashboardController::class, 'deactivateCompany'])->name('companies.deactivate');
        Route::patch('/internships/{internship}', [AdminDashboardController::class, 'updateInternship'])->name('internships.update');

        // ---- docs/phases.md Phase 1-3: users, mentor invites, assignments, completion ----
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::post('/company-mentors', [UserManagementController::class, 'inviteMentor'])->name('companyMentors.invite');
        Route::patch('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/deactivate', [UserManagementController::class, 'deactivate'])->name('users.deactivate');
        Route::patch('/users/{user}/roles', [UserManagementController::class, 'updateRoles'])->name('users.updateRoles');
        Route::patch('/company-mentors/{mentor}', [UserManagementController::class, 'updateMentor'])->name('companyMentors.update');
        Route::post('/company-mentors/{mentor}/deactivate', [UserManagementController::class, 'deactivateMentor'])->name('companyMentors.deactivate');

        Route::post('/internships/{internship}/assign-supervisor', [InternshipWorkflowController::class, 'assignSupervisor'])
            ->name('internships.assignSupervisor');
        Route::post('/internships/{internship}/assign-mentor', [InternshipWorkflowController::class, 'assignMentor'])
            ->name('internships.assignMentor');
        Route::get('/internships/{internship}/completion-checklist', [InternshipWorkflowController::class, 'checklist'])
            ->name('internships.completionChecklist');
        Route::patch('/internships/{internship}/status', [InternshipWorkflowController::class, 'updateStatus'])
            ->name('internships.updateStatus');
    });

// Shared, role-agnostic API actions referenced directly by admin partials
// (also usable by other role dashboards later, hence outside the admin/ prefix).
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/api/documents/{document}/verify', [AdminDashboardController::class, 'verifyDocument'])
        ->middleware('role:admin|faculty_supervisor')
        ->name('documents.verify');

    Route::patch('/api/notifications/{id}/read', [AdminDashboardController::class, 'markNotificationRead'])
        ->name('notifications.read');
});