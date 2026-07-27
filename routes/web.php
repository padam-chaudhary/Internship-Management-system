<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth.login');
});

// Route::middleware(['auth', 'verified'])->group(function () {
Route::middleware(['auth'])->group(function () {

    // Common Student & General Routes
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::get('/internship', function () {
        return view('internship.index');
    })->name('internship.index');

    Route::get('/documents', function () {
        return view('documents.index');
    })->name('documents.index');

    Route::get('/feedback', function () {
        return view('feedback.index');
    })->name('feedback.index');

    Route::get('/reports', function () {
        return view('reports.index');
    })->name('reports.index');

    Route::get('/notifications', function () {
        return view('notifications.index');
    })->name('notifications.index');

    // Profile Routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
    Route::delete('/profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Admin / Supervisor Protected Routes
    Route::middleware(['role:admin|faculty'])->group(function () {
        // Future administrative management routes
    });
});

require __DIR__.'/auth.php';