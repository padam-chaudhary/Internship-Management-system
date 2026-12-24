<?php

use App\Http\Controllers\Mentor\MentorDashboardController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:company_mentor'])
    ->prefix('mentor')
    ->name('mentor.')
    ->group(function () {
        Route::get('/dashboard', [MentorDashboardController::class, 'index'])->name('dashboard');
        Route::get('/interns', [MentorDashboardController::class, 'interns'])->name('interns.index');
        Route::get('/verify', [MentorDashboardController::class, 'verifyIndex'])->name('verify.index');
        Route::post('/verify/{internship}/confirm', [MentorDashboardController::class, 'confirmVerification'])->name('verify.confirm');
        Route::post('/verify/{internship}/dispute', [MentorDashboardController::class, 'disputeVerification'])->name('verify.dispute');
        Route::get('/weekly-reports', [MentorDashboardController::class, 'weeklyReports'])->name('weekly-reports.index');

        Route::get('/documents', [MentorDashboardController::class, 'documentsIndex'])->name('documents.index');
        Route::post('/documents/final', [MentorDashboardController::class, 'uploadFinalDocument'])->name('documents.uploadFinal');
        Route::get('/documents/{document}/download', [MentorDashboardController::class, 'downloadDocument'])->name('documents.download');
        Route::delete('/documents/{document}', [MentorDashboardController::class, 'deleteDocument'])->name('documents.destroy');

        Route::get('/evaluations', [MentorDashboardController::class, 'evaluationsIndex'])->name('evaluations.index');
        Route::post('/evaluations/{internship}', [MentorDashboardController::class, 'submitEvaluation'])->name('evaluations.store');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
        Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

        // Notification count for real-time badge (returns JSON, no page refresh)
        Route::get('/notifications/count', function () {
            return response()->json([
                'unread_count' => Auth::user()->unreadNotifications()->count(),
            ]);
        })->name('notifications.count');

        // Profile page (view) + JSON API consumed by the Alpine component
        Route::get('/profile', [MentorDashboardController::class, 'profilePage'])->name('profile');
        Route::get('/api/profile', [MentorDashboardController::class, 'profileShow'])->name('api.profile.show');
        Route::put('/api/profile', [MentorDashboardController::class, 'profileUpdate'])->name('api.profile.update');
        Route::post('/api/profile/photo', [MentorDashboardController::class, 'profilePhotoUpdate'])->name('api.profile.photo.update');
        Route::delete('/api/profile/photo', [MentorDashboardController::class, 'profilePhotoDestroy'])->name('api.profile.photo.destroy');
        Route::put('/api/profile/password', [MentorDashboardController::class, 'profilePasswordUpdate'])->name('api.profile.password');
        Route::post('/api/profile/deactivate', [MentorDashboardController::class, 'profileDeactivate'])->name('api.profile.deactivate');
    });