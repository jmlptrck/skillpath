<?php

use App\Learning\CourseCatalog;
use App\Models\TeamInvitation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('course:check', function () {
    foreach (['laravel', 'python'] as $name) {
        $this->info(ucfirst($name));
        $catalog = new CourseCatalog($name);
        $lessons = collect($catalog->validated());
        $exams = collect($catalog->exams());
        $this->info(sprintf('%d exams, %d exam questions validated.', $exams->count(), $exams->sum(fn ($exam) => count($exam['questions']))));
        $this->info(sprintf('%d lessons, %d questions, %d exercises, %d examples validated.',
            $lessons->count(), $lessons->sum(fn ($unit) => count($unit['questions'])),
            $lessons->sum(fn ($unit) => count($unit['tasks'])), $lessons->sum(fn ($unit) => count($unit['examples']))));
    }
})->purpose('Validate the published curricula without modifying the database');

Schedule::call(function () {
    TeamInvitation::query()
        ->whereNotNull('expires_at')
        ->where('expires_at', '<', now())
        ->delete();
})->daily()->description('Delete expired team invitations');
