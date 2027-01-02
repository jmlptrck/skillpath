<?php

use App\Livewire\KnowledgeCheck;
use App\Livewire\NoteEditor;
use App\Models\Assessment;
use App\Models\Lesson;
use App\Models\User;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

test('a new local learner can register, verify, study and resume all personal evidence after signing in again', function () {
    $this->seed(CurriculumSeeder::class);
    Notification::fake();
    $login = ['email' => 'local-learner@example.test', 'password' => 'testing-password'];
    $this->post(route('register.store'), $login + ['name' => 'New learner', 'password_confirmation' => $login['password']])->assertSessionHasNoErrors();
    $learner = User::whereEmail($login['email'])->sole();
    $this->assertAuthenticatedAs($learner);
    $this->get(URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
        'id' => $learner->id, 'hash' => sha1($learner->email),
    ]))->assertRedirect();
    $this->post(route('logout'));
    $this->post(route('login.store'), $login)->assertSessionHasNoErrors();
    $this->get(route('paths.show', ['path' => 'laravel']))->assertOk();
    $lesson = Lesson::whereSlug('first-route')->sole();
    $this->get(route('lessons.show', ['lesson' => $lesson->slug]))->assertOk()->assertSee($lesson->title);
    $this->put(route('lessons.progress', ['lesson' => $lesson->slug]), ['completed' => true])->assertRedirect();
    $quiz = Assessment::whereType('quiz')->firstOrFail();
    Livewire::test(KnowledgeCheck::class, ['assessment' => $quiz])
        ->set('answers', array_column($quiz->questions, 'answer'))->call('submit')->assertHasNoErrors()->assertSet('score', count($quiz->questions));
    $xp = $learner->rewards()->sum('points');
    expect($xp)->toBeGreaterThan(0);
    $this->put(route('bookmarks.save', ['kind' => 'lesson', 'id' => $lesson->id]), ['saved' => 1])->assertRedirect();
    Livewire::test(NoteEditor::class, ['lesson' => $lesson])->set('body', 'Check the GET route in the browser.')->assertHasNoErrors();
    $this->post(route('logout'));
    $this->assertGuest();
    $this->post(route('login.store'), $login)->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($learner);
    $this->get(route('notes'))->assertOk()->assertSee('Check the GET route');
    $this->get(route('bookmarks'))->assertOk()->assertSee($lesson->title);
    expect($learner->progress()->whereBelongsTo($lesson)->sole()->completed_at)->not->toBeNull()
        ->and($learner->attempts()->sole()->score)->toBe(count($quiz->questions))
        ->and($learner->rewards()->sum('points'))->toBe($xp);
});
