<?php

use App\Http\Controllers\Admin\AdminDashboardController;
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
        Route::get('/api/students', [AdminDashboardController::class, 'students'])->name('api.students');
        Route::get('/api/internships', [AdminDashboardController::class, 'internships'])->name('api.internships');
        Route::get('/api/companies', [AdminDashboardController::class, 'companies'])->name('api.companies');
        Route::get('/api/faculty-supervisors', [AdminDashboardController::class, 'facultySupervisors'])->name('api.facultySupervisors');
        Route::get('/api/company-mentors', [AdminDashboardController::class, 'companyMentors'])->name('api.companyMentors');
        Route::get('/api/weekly-reports', [AdminDashboardController::class, 'weeklyReports'])->name('api.weeklyReports');
        Route::get('/api/documents', [AdminDashboardController::class, 'documents'])->name('api.documents');
        Route::get('/api/evaluations', [AdminDashboardController::class, 'evaluations'])->name('api.evaluations');
        Route::get('/api/notifications', [AdminDashboardController::class, 'notifications'])->name('api.notifications');
        Route::get('/api/analytics', [AdminDashboardController::class, 'analytics'])->name('api.analytics');
        Route::get('/api/sync-logs', [AdminDashboardController::class, 'syncLogs'])->name('api.syncLogs');
        Route::get('/api/settings', [AdminDashboardController::class, 'settings'])->name('api.settings');

        // ---- Actions ----
        Route::post('/internships/{internship}/verify', [AdminDashboardController::class, 'verifyInternship'])->name('internships.verify');
        Route::post('/internships/verify-all', [AdminDashboardController::class, 'verifyAllInternships'])->name('internships.verifyAll');
        Route::post('/job-portal/sync', [AdminDashboardController::class, 'triggerSync'])->name('jobportal.sync');
        Route::patch('/notifications/read-all', [AdminDashboardController::class, 'markAllNotificationsRead'])->name('notifications.readAll');
        Route::post('/settings/rotate-token', [AdminDashboardController::class, 'rotateToken'])->name('settings.rotateToken');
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