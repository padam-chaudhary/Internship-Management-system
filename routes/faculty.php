<?php

use App\Http\Controllers\Faculty\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Faculty Supervisor Routes
|--------------------------------------------------------------------------
| Role gate: `role:faculty_supervisor` (Spatie) on the whole group.
| Object-level rules (a supervisor may only act on their ASSIGNED students) are
| enforced by InternshipPolicy / WeeklyReportPolicy / DocumentPolicy via
| $this->authorize() inside the controller — see docs/security.md §2.
*/

Route::middleware(['auth', 'role:faculty_supervisor'])->prefix('faculty')->name('faculty.')->group(function () {

    Route::get('/dashboard', function () {
        $supervisor = \App\Models\FacultySupervisor::where('user_id', auth()->id())
            ->with('user')
            ->firstOrFail();

        return view('faculty.dashboard', compact('supervisor'));
    })->name('dashboard');

    Route::prefix('api')->name('api.')->group(function () {
        Route::post('/profile/photo', [DashboardController::class, 'updatePhoto'])->name('profile.photo.update');
        Route::delete('/profile/photo', [DashboardController::class, 'destroyPhoto'])->name('profile.photo.destroy');

        Route::get('/overview', [DashboardController::class, 'overview'])->name('overview');
        Route::get('/students', [DashboardController::class, 'students'])->name('students');

        Route::get('/reports', [DashboardController::class, 'weeklyReports'])->name('reports.index');
        // Was '/faculty/api/reports/{report}' — this group is already nested under
        // prefix('faculty') -> prefix('api'), so that literal string doubled up to
        // /faculty/api/faculty/api/reports/{report}, which never matched the blade's
        // fetch to /faculty/api/reports/${report.id}. Fixed to just '/reports/{report}'
        // so it resolves relative to the group prefixes, and gave it a name for consistency.
        Route::patch('/reports/{report}', [DashboardController::class, 'reviewReport'])->name('reports.update');

        Route::get('/documents', [DashboardController::class, 'documents'])->name('documents.index');

        Route::get('/cohort', [DashboardController::class, 'cohort'])->name('cohort.index');
        Route::get('/notifications', [DashboardController::class, 'notifications'])->name('notifications.index');
        Route::patch('/notifications/read-all', [DashboardController::class, 'markAllNotificationsRead'])->name('notifications.readAll');
        Route::patch('/notifications/{notification}/read', [DashboardController::class, 'markNotificationRead'])->name('notifications.read');

        Route::get('/evaluations', [DashboardController::class, 'evaluations'])->name('evaluations.index');

        Route::post('/internships/{internship}/feedback', [DashboardController::class, 'storeFeedback'])->name('feedback.store');
        Route::post('/internships/{internship}/recommend-completion', [DashboardController::class, 'recommendCompletion'])->name('internships.recommendCompletion');

        Route::get('/profile', [DashboardController::class, 'profile'])->name('profile.show');
        Route::put('/profile', [DashboardController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profile/password', [DashboardController::class, 'updatePassword'])->name('profile.password');
        Route::post('/profile/deactivate', [DashboardController::class, 'requestDeactivation'])->name('profile.deactivate');
    });
});