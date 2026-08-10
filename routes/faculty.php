<?php

use App\Http\Controllers\Faculty\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Faculty Supervisor Routes
|--------------------------------------------------------------------------
|
| STILL UNRESOLVED FROM THE LAST TWO ROUNDS: there is no role/gate
| middleware in this app (no Spatie, no `role` column). `auth` alone
| means ANY logged-in user — student, company mentor, whoever — can hit
| every route below. DashboardController::supervisorOrFail() will 403/404
| them once they're inside a method, but they can still reach the page
| shell and see the layout before that check fires on the first fetch.
| If that's not acceptable, you need a real gate here, e.g.:
|
|   Route::middleware(['auth', function ($request, $next) {
|       abort_unless(
|           \App\Models\FacultySupervisor::where('user_id', auth()->id())->exists(),
|           403
|       );
|       return $next($request);
|   }])->group(...)
|
| I haven't added that as global middleware here because it's a decision
| you should make deliberately, not one I should bury in a routes file.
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

        Route::get('/weekly-reports', [DashboardController::class, 'weeklyReports'])->name('reports.index');
        Route::patch('/weekly-reports/{report}', [DashboardController::class, 'reviewWeeklyReport'])->name('reports.review');

        Route::get('/documents', [DashboardController::class, 'documents'])->name('documents.index');

        Route::get('/cohort', [DashboardController::class, 'cohort'])->name('cohort.index');
        Route::get('/notifications', [DashboardController::class, 'notifications'])->name('notifications.index');

        Route::get('/evaluations', [DashboardController::class, 'evaluations'])->name('evaluations.index');

        Route::post('/internships/{internship}/feedback', [DashboardController::class, 'storeFeedback'])->name('feedback.store');

        Route::get('/profile', [DashboardController::class, 'profile'])->name('profile.show');
        Route::put('/profile', [DashboardController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profile/password', [DashboardController::class, 'updatePassword'])->name('profile.password');
        Route::post('/profile/deactivate', [DashboardController::class, 'requestDeactivation'])->name('profile.deactivate');
    });
});