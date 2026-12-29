<?php

use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\LaravelToolkitController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\PythonToolkitController;
use App\Http\Controllers\StudyController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', [LearningController::class, 'dashboard'])->name('dashboard');
        Route::get('roadmap', [LearningController::class, 'roadmap'])->name('roadmap');
        Route::get('paths/{path:slug}', [LearningController::class, 'path'])->name('paths.show');
        Route::get('lessons/{lesson:slug}', [LearningController::class, 'lesson'])->name('lessons.show');
        Route::put('lessons/{lesson:slug}/progress', [LearningController::class, 'progress'])->name('lessons.progress');
        Route::put('lessons/{lesson:slug}/exercises/{task}', [LearningController::class, 'submitExercise'])->name('lessons.exercise');
        Route::get('activities/{assessment:slug}', [AssessmentController::class, 'show'])->name('activities.show');
        Route::get('attempts/{attempt}', [AssessmentController::class, 'history'])->whereNumber('attempt')->name('attempts.show');
        Route::get('datasets/store-sales.csv', [AssessmentController::class, 'download'])->name('sales.download');
        Route::get('python/lab/ferry.csv', [AssessmentController::class, 'ferry'])->name('python.ferry');
        Route::get('python/lab/{assessment:slug}/dataset', [AssessmentController::class, 'laboratory'])->name('python.laboratory');
        Route::get('python/toolkit', [PythonToolkitController::class, 'show'])->name('python.toolkit');
        Route::get('python/toolkit/runtime-check', [PythonToolkitController::class, 'runtimeCheck'])->name('python.runtime-check');
        Route::get('laravel/toolkit', LaravelToolkitController::class)->name('laravel.toolkit');
        Route::post('python/toolkit', [PythonToolkitController::class, 'compare'])->name('python.compare');
        Route::get('python/{lesson:slug}/materials/{file}', [LearningController::class, 'material'])->name('python.material');
        Route::get('python/{lesson:slug}/chart', [LearningController::class, 'chart'])->name('python.chart');
        Route::get('search', [LibraryController::class, 'search'])->name('search');
        Route::get('notes', [LibraryController::class, 'notes'])->name('notes');
        Route::get('lessons/{lesson:slug}/notes/new', [LibraryController::class, 'create'])->name('notes.create');
        Route::get('notes/{note}', [LibraryController::class, 'edit'])->whereNumber('note')->name('notes.edit');
        Route::delete('notes/{note}', [LibraryController::class, 'remove'])->whereNumber('note')->name('notes.remove');
        Route::get('bookmarks', [LibraryController::class, 'bookmarks'])->name('bookmarks');
        Route::put('bookmarks/{kind}/{id}', [LibraryController::class, 'bookmark'])
            ->whereIn('kind', ['lesson', 'assessment'])->whereNumber('id')->name('bookmarks.save');
        Route::post('study/pulse', [StudyController::class, 'pulse'])->name('study.pulse');
        Route::put('study/preferences', [StudyController::class, 'preferences'])->name('study.preferences');
        Route::get('analytics', [StudyController::class, 'analytics'])->name('analytics');
        Route::get('calendar', [StudyController::class, 'calendar'])->name('calendar');
        Route::get('achievements', [StudyController::class, 'achievements'])->name('achievements');
        Route::get('review', [StudyController::class, 'review'])->name('review');
        Route::post('review/{attempt}/{index}', [StudyController::class, 'retry'])
            ->whereNumber(['attempt', 'index'])->name('review.retry');
    });

require __DIR__.'/settings.php';
