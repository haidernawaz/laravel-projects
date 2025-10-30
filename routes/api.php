<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');



use App\Http\Controllers\AuthTokenController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ChatController;





Route::post('/register', [AuthTokenController::class,'register']);
Route::post('/login',    [AuthTokenController::class,'login']);
Route::post('/subjects', [SubjectController::class, 'store']);

    // Route::get('/fetch-messages', [MessageController::class, 'fetchMessage'])->name('fetch.messages');


Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthTokenController::class,'logout']);

    Route::get('/fetch-messages', [MessageController::class, 'fetchMessage'])->name('fetch.messages');

        Route::get('fetch-user', [ChatController::class,'fetchUser']);
    // Route::get('chat/{user}',[ChatController::class,'show'])->name('chat');

    Route::get('messages/{user}',[ChatController::class,'getMessage']);
    Route::post('messages/{user}',[ChatController::class,'sendMessage']);

Route::delete('/messages/{message}', [ChatController::class, 'destroy']);
Route::delete('/messages/clear/{user}', [ChatController::class, 'clearChat']);


    // Attendance
    Route::post('/attendance/mark', [AttendanceController::class,'mark']); // teacher only
    Route::get('/attendance/report/{student}', [AttendanceController::class,'report']);

    // Grades
    Route::post('/grades', [GradeController::class,'store']); // teacher only
    Route::get('/grades/result/{student}', [GradeController::class,'result']);

    Route::get('/my-grade', [GradeController::class,'apiMyGrade']); // Student only


    Route::post('/messages/send', [MessageController::class, 'sendMessage']);
    Route::get('/messages/{userId}', [MessageController::class, 'getMessages']);

});

Route::get('/login',    [AuthTokenController::class,'login'])->name('login');


