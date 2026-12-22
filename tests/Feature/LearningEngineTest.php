<?php

use App\Learning\LearningRewards;
use App\Learning\Performance;
use App\Learning\StudyHistory;
use App\Livewire\KnowledgeCheck;
use App\Livewire\NoteEditor;
use App\Models\Assessment;
use App\Models\Lesson;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\CurriculumSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(CurriculumSeeder::class);
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->first = Lesson::whereSlug('first-route')->firstOrFail();
    $this->quiz = Assessment::whereType('quiz')->firstOrFail();
});

test('guided prerequisites apply on reads writes and saved positions without locking another path', function () {
    $url = route('lessons.show', ['lesson' => 'product-parameter']);
    $this->get($url)->assertOk()->assertSee('Lesson locked')->assertDontSee('One route, many products');
    $this->put(route('lessons.progress', ['lesson' => 'product-parameter']), ['completed' => 1])->assertForbidden();
    $this->postJson(route('study.pulse'), [
        'lesson' => Lesson::whereSlug('product-parameter')->first()->id, 'position' => 5, 'seconds' => 0,
    ])->assertForbidden();
    $this->get(route('lessons.show', ['lesson' => 'revenue']))->assertSee('Mark as complete');
    $this->put(route('study.preferences'), ['free_study' => 1])->assertRedirect();
    $this->get($url)->assertSee('One route, many products');
    $this->put(route('study.preferences'), ['free_study' => 0]);
    $this->put(route('lessons.progress', ['lesson' => 'first-route']), ['completed' => true]);
    $this->get($url)->assertSee('Previous lesson')->assertSee('Next lesson');
});

test('a saved reading position and completion survive logout and login', function () {
    $this->put(route('lessons.progress', ['lesson' => 'first-route']), ['completed' => true]);
    $this->postJson(route('study.pulse'), [
        'seconds' => 0, 'lesson' => Lesson::whereSlug('revenue')->first()->id, 'position' => 54,
    ])->assertOk();
    $this->post(route('logout'));
    $this->assertGuest();
    $this->post(route('login.store'), ['email' => $this->user->email, 'password' => 'password'])->assertRedirect();
    $this->get(route('dashboard'))->assertOk()->assertSee('Resume: Calculate revenue with Python')->assertSee('1 of 3 lessons complete');
    $this->get(route('lessons.show', ['lesson' => 'revenue']))->assertSee('Reading position: 54%');
});

test('personal notes autosave safely, support Markdown, search, ownership checks and deletion', function () {
    $editor = Livewire::test(NoteEditor::class, ['lesson' => $this->first])
        ->set('body', 'starter')->assertHasNoErrors();
    $note = $this->user->notes()->sole();
    $editor->set('body', "**index**\n\n```php\necho 123;\n```\n<script>alert(1)</script>")
        ->assertSee('<strong>index</strong>', false)->assertSee('echo 123;')->assertDontSee('<script>alert(1)</script>', false);
    $editor->set('body', '')->assertHasErrors('body');
    $this->get(route('notes', ['q' => 'index']))->assertOk()->assertSee('echo 123;');
    $this->get(route('notes', ['q' => 'unrelated']))->assertSee('No matching notes');
    $this->get(route('notes.edit', ['note' => $note]))->assertOk()->assertSee('echo 123;');
    $this->get(route('notes.create', ['lesson' => 'first-route']))->assertOk();
    $other = User::factory()->create();
    $this->actingAs($other)->get(route('notes'))->assertDontSee('echo 123;');
    $this->get(route('notes.edit', ['note' => $note]))->assertNotFound();
    $this->delete(route('notes.remove', ['note' => $note]))->assertNotFound();
    $this->actingAs($this->user)->delete(route('notes.remove', ['note' => $note, 'current_team' => $this->user->currentTeam->slug]))->assertRedirect();
    expect($this->user->notes()->count())->toBe(0);
});

test('lesson and activity bookmarks are idempotent, removable and private across filters', function () {
    $lesson = ['kind' => 'lesson', 'id' => $this->first->id];
    $activity = ['kind' => 'assessment', 'id' => Assessment::whereSlug('store-sales')->first()->id];
    foreach ([$lesson, $activity, $lesson] as $target) {
        $this->put(route('bookmarks.save', $target), ['saved' => 1])->assertRedirect();
    }
    expect($this->user->bookmarks()->count())->toBe(2);
    $this->get(route('bookmarks', ['path' => 'laravel']))->assertSee($this->first->title)->assertDontSee('Regional sales analysis');
    $this->get(route('bookmarks', ['path' => 'python']))->assertSee('Regional sales analysis')->assertDontSee($this->first->title);
    $this->actingAs(User::factory()->create())->get(route('bookmarks', ['path' => 'python']))->assertSee('No bookmarks');
    $this->put(route('bookmarks.save', $lesson), ['saved' => 0]);
    expect($this->user->bookmarks()->count())->toBe(2);
    $this->actingAs($this->user)->put(route('bookmarks.save', [...$activity, 'current_team' => $this->user->currentTeam->slug]), ['saved' => 0])->assertRedirect();
    expect($this->user->bookmarks()->count())->toBe(1);
});

test('curriculum search combines terms across definitions, modules, topics and difficulty', function () {
    $this->get(route('search', ['q' => 'regex storefront']))->assertSee('Read a product from the URL')->assertDontSee('Calculate revenue');
    $this->get(route('search', ['q' => 'CSV grouping', 'path' => 'python', 'difficulty' => 'Intermediate']))->assertSee('Analyze sales from a CSV file');
    $this->get(route('search', ['q' => 'CSV', 'path' => 'laravel']))->assertSee('No matches');
    $this->get(route('search', ['difficulty' => 'unknown']))->assertSessionHasErrors('difficulty');
});

test('a learner may save all goal presets and a bounded custom target', function () {
    foreach ([15, 30, 60, 120, 43] as $minutes) {
        $this->put(route('study.preferences'), ['goal_minutes' => $minutes])->assertSessionHasNoErrors();
        expect($this->user->fresh()->goal_minutes)->toBe($minutes);
    }
    foreach ([0, -1, 1441, 3.5] as $minutes) {
        $this->put(route('study.preferences'), ['goal_minutes' => $minutes])->assertSessionHasErrors('goal_minutes');
    }
    $this->get(route('calendar'))->assertOk()->assertSee('of 43 minutes');
});

test('pulses cannot double count overlapping tabs or credit an idle gap and split at Manila midnight', function () {
    $this->travelTo(CarbonImmutable::parse('2026-01-31 15:59:55 UTC'));
    $url = route('study.pulse');
    $this->postJson($url, ['seconds' => 10])->assertJson(['credited' => 0]);
    $this->travel(10)->seconds();
    $this->postJson($url, ['seconds' => 10])->assertJson(['credited' => 10]);
    $this->postJson($url, ['seconds' => 10])->assertJson(['credited' => 0]);
    $this->travel(3)->hours();
    $this->postJson($url, ['seconds' => 10])->assertJson(['credited' => 0]);
    $this->postJson($url, ['seconds' => 900])->assertUnprocessable();
    expect($this->user->studyDays()->pluck('seconds', 'day')->all())->toBe(['2026-01-31' => 5, '2026-02-01' => 5]);
    $this->get(route('calendar', ['month' => '2026-01']))->assertOk()->assertSee('January 2026')->assertSee('0m 5s');
    $this->travelBack();
});

test('streaks include yesterday, stop at gaps, count longest runs and permanently unlock milestones', function () {
    $today = StudyHistory::today();
    foreach ([...range(1, 30), 40, 41] as $offset) {
        $this->user->studyDays()->create(['day' => $today->subDays($offset)->toDateString(), 'seconds' => 60]);
    }
    $history = app(StudyHistory::class);
    $stats = $history->summary($history->days($this->user));
    expect($stats)->toMatchArray(['current' => 30, 'longest' => 30, 'total' => 32, 'consistency' => 29]);
    app(LearningRewards::class)->unlock($this->user);
    expect($this->user->achievements()->count())->toBe(3);
    $this->travel(1)->day();
    expect($history->summary($history->days($this->user))['current'])->toBe(0);
    $this->travelBack();
});

test('module, lesson and path rewards are granted only once even after reopening', function () {
    foreach (['first-route', 'product-parameter', 'blade-product', 'revenue', 'order-totals', 'csv-sales'] as $slug) {
        $this->put(route('lessons.progress', ['lesson' => $slug]), ['completed' => 1])->assertRedirect();
    }
    foreach ([0, 1, 1] as $state) {
        $this->put(route('lessons.progress', ['lesson' => 'first-route']), ['completed' => $state])->assertRedirect();
    }
    expect($this->user->rewards()->sum('points'))->toBe(260)
        ->and($this->user->achievements()->pluck('name')->all())->toContain('First Steps', 'Laravel Beginner', 'Python Beginner');
    $this->get(route('achievements'))->assertOk()->assertSee('Level 3')->assertSee('260 XP');
});

test('a passing quiz can earn the perfect bonus only once and activities reward distinct completions', function () {
    $answers = array_column($this->quiz->questions, 'answer');
    $passing = $answers;
    $passing[1] = 'product';
    Livewire::test(KnowledgeCheck::class, ['assessment' => $this->quiz])
        ->set('answers', $passing)->call('submit')->assertSet('score', 2);
    expect($this->user->rewards()->sum('points'))->toBe(20);
    foreach (Assessment::all() as $activity) {
        $keys = array_column($activity->questions, 'answer');
        Livewire::test(KnowledgeCheck::class, ['assessment' => $activity])
            ->set('answers', $keys)->call('submit')->assertHasNoErrors()
            ->call('retry')->set('answers', $keys)->call('submit')->assertHasNoErrors();
    }
    expect($this->user->rewards()->sum('points'))->toBe(620)
        ->and($this->user->achievements()->pluck('name')->all())->toContain('Quiz Master', 'First Perfect Quiz', 'Dataset Explorer', 'Business Analyst', 'Problem Solver', 'Data Cleaning Specialist');
    $this->get(route('analytics'))->assertOk()->assertViewHas('activities', 3)->assertViewHas('average', 88.9);
});

test('weak topics, recommendations and retries use the actual original answers and isolate accounts', function () {
    $answers = array_column($this->quiz->questions, 'answer');
    $answers[1] = 'product';
    Livewire::test(KnowledgeCheck::class, ['assessment' => $this->quiz])->set('answers', $answers)->call('submit');
    $attempt = $this->user->attempts()->sole();
    $target = ['attempt' => $attempt->id, 'index' => 1];
    $this->get(route('analytics'))->assertOk()->assertSee('Route parameters')->assertSee('Read a product from the URL')->assertSee('66.7%');
    $this->get(route('dashboard'))->assertOk()->assertSee('Topics to revisit');
    $this->get(route('review'))->assertOk()->assertSee('My answer:')->assertSee($this->quiz->questions[1]['explanation']);
    $this->post(route('review.retry', $target), ['answer' => 'invalid'])->assertSessionHasErrors('answer');
    $this->post(route('review.retry', ['attempt' => $attempt->id, 'index' => 0]), ['answer' => 'pen'])->assertNotFound();
    foreach (range(1, 4) as $number) {
        $this->post(route('review.retry', $target), ['answer' => 'pen'])->assertRedirect();
    }
    $topics = app(Performance::class)->topics($this->user);
    expect($topics['Route parameters']['percent'])->toEqual(80)
        ->and($this->user->rewards()->sum('points'))->toBe(20);
    $this->get(route('review'))->assertSee('Last retry: pen');
    $this->get(route('analytics'))->assertSee('No weak topics detected')->assertViewHas('average', 66.7);
    $this->actingAs(User::factory()->create())->get(route('review'))->assertSee('No mistakes');
    $this->post(route('review.retry', $target), ['answer' => 'pen'])->assertNotFound();
    $this->get(route('analytics'))->assertViewHas('average', null)->assertViewHas('completed', 0);
});

test('repeatable upgrades retain original dates, answers and ownership without awarding twice', function () {
    $date = CarbonImmutable::parse('2026-03-04 16:05:00 UTC');
    $this->user->progress()->create(['lesson_id' => $this->first->id, 'completed_at' => $date]);
    $original = $this->user->attempts()->make([
        'assessment_id' => $this->quiz->id,
        'answers' => array_column($this->quiz->questions, 'answer'),
        'score' => 3,
        'total' => 3,
    ]);
    $original->created_at = $date;
    $original->save();
    $this->seed(CurriculumSeeder::class);
    $this->seed(CurriculumSeeder::class);
    expect($original->fresh()->answers)->toBe($original->answers)
        ->and($original->fresh()->questions)->toBe($this->quiz->questions)
        ->and($this->user->rewards()->sum('points'))->toBe(40)
        ->and($this->user->progress()->count())->toBe(1)
        ->and(app(StudyHistory::class)->days($this->user)->keys()->all())->toBe(['2026-03-05']);
});

test('capstone requires correct code and acceptance checks without executing learner input', function () {
    $capstone = Assessment::whereType('capstone')->firstOrFail();
    $answers = array_column($capstone->questions, 'answer');
    $answers[0] = 'throw new Exception();';
    $session = Livewire::test(KnowledgeCheck::class, ['assessment' => $capstone])
        ->set('answers', $answers)->call('submit')->assertSet('score', 4);
    expect($this->user->rewards()->sum('points'))->toBe(0);
    $answers[0] = 'return view("item", ["code" => $sku]);';
    $session->call('retry')->set('answers', $answers)->call('submit')->assertSet('score', 5);
    expect($this->user->rewards()->sum('points'))->toBe(500);
});

test('reports derive daily and monthly minutes, XP and consistency from only this learner', function () {
    $this->travelTo(CarbonImmutable::parse('2026-04-30 16:45:00 UTC'));
    $this->user->studyDays()->create(['day' => '2026-04-30', 'seconds' => 600]);
    $this->user->studyDays()->create(['day' => '2026-05-01', 'seconds' => 1500]);
    $this->put(route('lessons.progress', ['lesson' => 'first-route']), ['completed' => true]);
    $this->get(route('analytics'))->assertOk()
        ->assertViewHas('weekly', fn ($rows) => $rows->last()['minutes'] == 25 && $rows->last()['xp'] === 10)
        ->assertViewHas('monthly', fn ($rows) => $rows[4]['minutes'] == 10 && $rows[5]['minutes'] == 25)
        ->assertViewHas('study', fn ($study) => $study['consistency'] === 2 && $study['seconds'] === 2100);
    $this->actingAs(User::factory()->create())->get(route('analytics'))
        ->assertViewHas('study', fn ($study) => $study['seconds'] === 0)
        ->assertViewHas('weekly', fn ($rows) => $rows->sum('xp') === 0);
    $this->travelBack();
});

test('all private learning pages require a verified member and downloads remain protected', function () {
    $urls = collect(['search', 'notes', 'bookmarks', 'review', 'calendar', 'analytics', 'achievements', 'sales.download'])
        ->map(fn ($name) => route($name));
    $this->actingAs(User::factory()->create());
    foreach ($urls as $url) {
        $this->get($url)->assertForbidden();
    }
    $this->actingAs(User::factory()->unverified()->create());
    foreach ($urls as $url) {
        $this->get($url)->assertRedirect(route('verification.notice'));
    }
    auth()->logout();
    foreach ($urls as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
});
