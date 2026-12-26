<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\Workshop7EvaluationController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::get('/evaluation', [Workshop7EvaluationController::class, 'index'])->name('evaluation.index');
Route::get('/evaluation/evidence', [Workshop7EvaluationController::class, 'evidence'])->name('evaluation.evidence');
Route::get('/evaluation/download', [Workshop7EvaluationController::class, 'download'])->name('evaluation.download');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/students/data', [StudentController::class, 'data'])->name('students.data');
    Route::resource('students', StudentController::class);

    Route::get('/courses/search', [CourseController::class, 'search'])->name('courses.search');
    Route::resource('courses', CourseController::class);
});
