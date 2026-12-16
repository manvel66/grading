<?php

use App\Http\Controllers\Student;
use App\Http\Controllers\Teacher;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::get('/dashboard', fn () => auth()->user()->role === 'teacher'
    ? redirect()->route('teacher.exams.index')
    : redirect()->route('student.exams.index'))->middleware('auth')->name('dashboard');

Route::middleware(['auth', EnsureRole::class . ':teacher'])->prefix('guru')->name('teacher.')->group(function () {
    Route::resource('exams', Teacher\ExamController::class)->only(['index', 'store', 'show', 'destroy']);
    Route::post('exams/{exam}/publish', [Teacher\ExamController::class, 'togglePublish'])->name('exams.publish');

    Route::post('exams/{exam}/questions', [Teacher\QuestionController::class, 'store'])->name('questions.store');
    Route::put('questions/{question}', [Teacher\QuestionController::class, 'update'])->name('questions.update');
    Route::delete('questions/{question}', [Teacher\QuestionController::class, 'destroy'])->name('questions.destroy');

    Route::get('exams/{exam}/results', [Teacher\GradingController::class, 'results'])->name('exams.results');
    Route::post('exams/{exam}/grade', [Teacher\GradingController::class, 'start'])->name('exams.grade');
    Route::get('exams/{exam}/progress', [Teacher\GradingController::class, 'progress'])->name('exams.progress');
    Route::get('ai/status', [Teacher\AiStatusController::class, 'show'])->name('ai.status');
    Route::get('exams/{exam}/export/{format}', [Teacher\GradingController::class, 'export'])
        ->whereIn('format', ['xlsx', 'csv'])->name('exams.export');
});

Route::middleware(['auth', EnsureRole::class . ':student'])->prefix('siswa')->name('student.')->group(function () {
    Route::get('exams', [Student\ExamController::class, 'index'])->name('exams.index');
    Route::get('exams/{exam}', [Student\ExamController::class, 'show'])->name('exams.show');
    Route::post('exams/{exam}', [Student\ExamController::class, 'submit'])->name('exams.submit');
});

require __DIR__ . '/auth.php';
