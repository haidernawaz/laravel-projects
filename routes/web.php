<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthTokenController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ChatController;


// Public routes
Route::get('/', fn() => view('welcome'));

Route::get('/login', [AuthTokenController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthTokenController::class, 'webLogin']);
Route::post('/users/import', [AuthTokenController::class, 'import'])->name('users.import');
Route::get('/export/users', [AuthTokenController::class, 'exportAllUsers'])->name('export.users');

Route::view('profile','/')->name('user.profileview');

// Protected routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthTokenController::class, 'webLogout'])->name('logout');



    Route::get('dashboard', [ChatController::class,'webFetchUser'])->name('dashboard');
    Route::get('chat/{user}',[ChatController::class,'show'])->name('chat');

    Route::get('messages/{user}',[ChatController::class,'getMessage']);
    Route::post('messages/{user}',[ChatController::class,'sendMessage']);

Route::delete('/messages/{message}', [ChatController::class, 'destroy']);
Route::delete('/messages/clear/{user}', [ChatController::class, 'clearChat']);


    // Student routes
    Route::middleware('role:student')->group(function () {
        Route::get('/attendance/my-report', [AttendanceController::class, 'myReport'])
            ->name('attendance.report');
    });

    // Teacher routes
    Route::middleware('role:teacher')->group(function () {
        Route::get('/attendance/mark', [AttendanceController::class, 'form'])->name('attendance.form');
        Route::post('/attendance/mark', [AttendanceController::class, 'markWeb'])->name('attendance.store');

        Route::get('/attendance/report', [AttendanceController::class, 'teacherReportPage'])
            ->name('attendance.teacherreport1');
        Route::post('/attendance/report', [AttendanceController::class, 'teacherReport'])
            ->name('attendance.teacherreport');
    });
});


