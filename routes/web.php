<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\InternshipController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth.login');
});

Route::middleware(['auth'])->group(function () {

    // /dashboard is the post-login landing URL for every role.
    // DashboardController redirects admin / faculty_supervisor / company_mentor
    // to their own dashboards, so this route intentionally has no role middleware.
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ---------------------------------------------------------------
    // Shared downloads — NOT student-only. Mentors/faculty/admin must be able
    // to open report attachments. Authorization lives in DocumentController.
    // ---------------------------------------------------------------
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])
        ->name('documents.download');
    Route::get('/documents/attachments/{studentDocument}/download', [DocumentController::class, 'downloadStudentDocument'])
        ->name('documents.attachments.download');

    // ---------------------------------------------------------------
    // Student-only area
    // ---------------------------------------------------------------
    Route::middleware(['role:student'])->group(function () {

        // Internship (view only — Admin creates/edits records per architecture.md §8)
        Route::get('/internship', [InternshipController::class, 'index'])->name('internship.index');

        // Documents (standalone upload / list / delete of the student's own files)
        Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::delete('/documents/{studentDocument}', [DocumentController::class, 'destroy'])->name('documents.destroy');

        // Reports
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/create', [ReportController::class, 'create'])->name('reports.create');
        Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');
        Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
        Route::get('/reports/{report}/edit', [ReportController::class, 'edit'])->name('reports.edit');
        Route::put('/reports/{report}', [ReportController::class, 'update'])->name('reports.update');

        // Feedback
        Route::get('/feedback', [FeedbackController::class, 'index'])->name('feedback.index');
        Route::post('/feedback/request', [FeedbackController::class, 'storeRequest'])->name('feedback.request.store');

        // Notification count for real-time badge (returns JSON, no page refresh)
        Route::get('/notifications/count', function () {
            return response()->json([
                'unread_count' => Auth::user()->unreadNotifications()->count(),
            ]);
        })->name('notifications.count');
    });

    // ---------------------------------------------------------------
    // Shared by every role (controllers must scope to the signed-in user)
    // ---------------------------------------------------------------
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    // read-all BEFORE the {notification} route so "read-all" is never bound as an id
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
    Route::delete('/profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/faculty.php';
require __DIR__.'/admin.php';
require __DIR__.'/mentor.php';