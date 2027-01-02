<?php

use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CodingController;
use App\Http\Controllers\CodingReviewController;
use App\Http\Controllers\DailyController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\DiagnosticController;
use App\Http\Controllers\FinalController;
use App\Http\Controllers\InterviewController;
use App\Http\Controllers\LaravelToolkitController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\PracticeController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PythonToolkitController;
use App\Http\Controllers\SimulationController;
use App\Http\Controllers\SkillChallengeController;
use App\Http\Controllers\SpaceController;
use App\Http\Controllers\StudyController;
use App\Http\Controllers\StudyNextController;
use App\Http\Controllers\WorkbenchController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', [LearningController::class, 'dashboard'])->name('dashboard');
        Route::get('skills', [PortfolioController::class, 'skills'])->name('skills');
        Route::controller(SkillChallengeController::class)->prefix('skills/practicals')->name('practicals.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'requestBrief')->middleware('throttle:10,1,practical-request')->name('request');
            Route::post('{challenge}', 'update')->whereNumber('challenge')->name('update');
        });
        Route::controller(InterviewController::class)->prefix('interviews')->name('interviews.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'start')->middleware('throttle:15,1,interview-start')->name('start');
            Route::get('{interview}', 'show')->whereNumber('interview')->name('show');
            Route::post('{interview}', 'save')->whereNumber('interview')->name('save');
        });
        Route::controller(ClientController::class)->prefix('clients')->name('clients.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('reports/{submission}', 'report')->whereNumber('submission')->name('report');
            Route::get('{client}', 'show')->name('show');
            Route::get('{client}/reference', 'reference')->name('reference');
            Route::get('{client}/application', 'application')->name('application');
            Route::post('{client}/milestones/{stage}', 'record')->whereNumber('stage')->name('record');
            Route::post('{client}', 'submit')->middleware('throttle:10,1,client-handover')->name('submit');
        });
        Route::controller(SimulationController::class)->prefix('simulations')->name('simulations.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('submissions/{submission}/{asset}', 'file')->whereNumber('submission')->name('file');
            Route::get('{assignment}', 'show')->name('show');
            Route::get('{assignment}/{pack}', 'bundle')->name('bundle');
            Route::post('{assignment}', 'submit')->middleware('throttle:10,1,simulations')->name('submit');
        });
        Route::get('study-plan', [PlanController::class, 'show'])->name('plan.show');
        Route::get('today', [DailyController::class, 'show'])->name('daily.show');
        Route::post('today', [DailyController::class, 'save'])->name('daily.save');
        Route::post('study-plan', [PlanController::class, 'store'])->name('plan.save');
        Route::post('study-plan/adjust', [PlanController::class, 'adjust'])->name('plan.adjust');
        Route::controller(DiagnosticController::class)->prefix('diagnostics')->name('diagnostics.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('start/{track}', 'start')->middleware('throttle:15,1,diagnostic-start')->name('start');
            Route::get('{exam}', 'show')->whereNumber('exam')->name('show');
            Route::post('{exam}', 'save')->whereNumber('exam')->middleware('throttle:180,1,diagnostic-save')->name('save');
        });
        Route::get('local-storage', [SpaceController::class, 'index'])->name('space');
        Route::delete('local-storage/{key}', [SpaceController::class, 'remove'])->name('space.remove');
        Route::controller(ProjectController::class)->prefix('projects')->name('projects.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('{project}', 'show')->name('show');
            Route::post('{project}/steps/{stage}', 'record')->whereNumber('stage')->name('step');
            Route::get('{project}/files/{asset}', 'download')->name('file');
        });
        Route::controller(FinalController::class)->prefix('finals')->name('finals.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('start/{subject}', 'start')->middleware('throttle:15,1,final-start')->name('start');
            Route::get('{exam}', 'show')->whereNumber('exam')->name('show');
            Route::post('{exam}', 'save')->whereNumber('exam')->middleware('throttle:180,1,final-save')->name('save');
        });
        Route::controller(PortfolioController::class)->prefix('portfolio')->name('portfolio.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->middleware('throttle:10,1,portfolio')->name('store');
            Route::get('{entry}/{kind}', 'file')->whereNumber('entry')->name('file');
        });
        Route::prefix('coding')->name('coding.')->controller(CodingController::class)->group(function () {
            Route::get('independence', 'independence')->name('independence');
            Route::get('history', 'history')->name('history');
            Route::get('evidence/{check}', [CodingReviewController::class, 'evidence'])->whereNumber('check')->name('evidence');
            Route::post('evidence/{check}', [CodingReviewController::class, 'share'])->whereNumber('check')->middleware('throttle:15,1')->name('share');
            Route::delete('evidence/{check}/{ticket}', [CodingReviewController::class, 'withdraw'])->whereUuid('ticket')->name('withdraw');
            Route::get('reviews', [CodingReviewController::class, 'inbox'])->name('inbox');
            Route::get('reviews/{ticket}', [CodingReviewController::class, 'read'])->whereUuid('ticket')->name('read');
            Route::post('reviews/{ticket}', [CodingReviewController::class, 'grade'])->whereUuid('ticket')->middleware('throttle:15,1')->name('grade');
            Route::get('next/{track}', [StudyNextController::class, 'show'])->name('next');
            Route::match(['get', 'post'], 'weekly/{track}', [StudyNextController::class, 'weekly'])->name('weekly');
            Route::post('exam/{ref}', 'exam')->name('exam');
            Route::get('{kind}/{ref}/{task}', 'show')->name('show');
            Route::put('{kind}/{ref}/{task}', 'update')->middleware('throttle:120,1')->name('update');
        });
        Route::prefix('practice')->name('practice.')->controller(PracticeController::class)->group(function () {
            Route::get('generator', [DatasetController::class, 'index'])->name('generator');
            Route::match(['get', 'post'], 'generated/{run}/clean', [WorkbenchController::class, 'clean'])->whereNumber('run')->middleware('throttle:60,1,simulator')->name('clean');
            Route::match(['get', 'post'], 'clusters', [WorkbenchController::class, 'cluster'])->middleware('throttle:12,1,cluster')->name('clusters');
            Route::post('generator', [DatasetController::class, 'create'])->middleware('throttle:15,1')->name('generate');
            Route::post('generator/{run}/regenerate', [DatasetController::class, 'regenerate'])->whereNumber('run')->middleware('throttle:15,1')->name('regenerate');
            Route::post('generator/{run}/review', [DatasetController::class, 'review'])->whereNumber('run')->name('review');
            Route::get('generator/{run}/{file}', [DatasetController::class, 'download'])->whereNumber('run')->middleware('throttle:20,1')->name('generated');
            Route::get('/', 'dashboard')->name('dashboard');
            Route::get('browse', 'browse')->name('browse');
            Route::get('history', 'history')->name('history');
            Route::post('start/{activity}', 'start')->name('start');
            Route::post('bookmark/{activity}', 'bookmark')->name('bookmark');
            Route::get('runs/{run}', 'show')->whereNumber('run')->name('show');
            Route::post('runs/{run}/hint/{step}', 'hint')->whereNumber(['run', 'step'])->name('hint');
            Route::post('runs/{run}', 'submit')->whereNumber('run')->middleware('throttle:30,1')->name('submit');
            Route::get('runs/{run}/files/{file}', 'download')->whereNumber('run')->name('download');
        });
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
