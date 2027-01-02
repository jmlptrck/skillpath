<?php

use App\Http\Controllers\InterviewController;
use App\Learning\Diagnostics;
use App\Learning\SkillMatrix;
use App\Learning\StudyHistory;
use App\Livewire\KnowledgeCheck;
use App\Models\Lesson;
use App\Models\SkillChallenge;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed();
    $this->learner = User::factory()->create();
    $this->actingAs($this->learner);
});

test('diagnostic classifications respect every boundary', function () {
    foreach ([[0, 39, 'Foundation Level'], [40, 59, 'Beginner Level'], [60, 74, 'Intermediate Knowledge'], [75, 89, 'Advanced Knowledge'], [90, 100, 'High Knowledge Proficiency']] as [$min,$max,$level]) {
        expect(Diagnostics::level($min))->toBe($level)->and(Diagnostics::level($max))->toBe($level);
    }
});

test('diagnostics have separate complete topic banks and immutable histories without awarding progress', function () {
    $this->get(route('diagnostics.index'))->assertOk()->assertSee('Skip assessment');
    $this->post(route('diagnostics.start', ['track' => 'other']))->assertNotFound();
    foreach (['laravel', 'python'] as $track) {
        $start = route('diagnostics.start', compact('track'));
        $this->post($start)->assertRedirect();
        $exam = $this->learner->diagnostics()->where('subject', $track)->sole();
        $id = $exam->id;
        $this->post($start)->assertRedirect(route('diagnostics.show', ['exam' => $id]));
        $paper = $exam->paper;
        expect(array_count_values(array_column($paper, 'kind')))->toBe(['Knowledge' => 30, 'Code interpretation' => 10, 'Debugging' => 5, 'Situation' => 5])
            ->and(array_unique(array_column($paper, 'prompt')))->toHaveCount(50)
            ->and(array_unique(array_column($paper, 'topic')))->toHaveCount($track === 'python' ? 18 : 17);
        foreach ($paper as $item) {
            expect($item['choices'])->toContain($item['answer'])->and(array_unique($item['choices']))->toHaveCount(3);
            expect($item['explanation'])->not->toBeEmpty();
        }
        $show = route('diagnostics.show', ['exam' => $id]);
        $save = route('diagnostics.save', ['exam' => $id]);
        $this->get($show)->assertOk()->assertSee('Submit assessment')->assertDontSee($paper[0]['explanation']);
        $data = ['revision' => 0, 'flags' => [3], 'answers' => array_slice(array_column($paper, 'answer'), 0, 30), 'score' => 100, 'finish' => false];
        $this->postJson($save, ['answers' => ['invented']] + $data)->assertStatus(422);
        $this->postJson($save, $data)->assertOk()->assertJsonPath('revision', 1);
        $this->postJson($save, $data)->assertStatus(409);
        $this->postJson($save, ['revision' => 1, 'finish' => true] + $data)->assertStatus(422);
        $this->postJson($save, ['revision' => 1, 'finish' => true, 'confirmed' => true] + $data)->assertOk();
        $this->postJson($save, $data)->assertStatus(409);
        $this->get($show)->assertOk()->assertSee('60%')->assertSee('Intermediate Knowledge')->assertSee('Start revision')->assertSee($paper[30]['title'])->assertSee($paper[0]['explanation']);
        $this->post($start)->assertRedirect();
        expect($exam->refresh()->score)->toBe(60)->and($exam->paper)->toBe($paper);
        $this->get(route('diagnostics.index'))->assertSee('Intermediate Knowledge');
    }
    expect($this->learner->diagnostics()->count())->toBe(4)
        ->and($this->learner->finalSittings()->count())->toBe(0)
        ->and($this->learner->progress()->count())->toBe(0)
        ->and($this->learner->attempts()->count())->toBe(0)
        ->and($this->learner->rewards()->count())->toBe(0);
    $other = User::factory()->create();
    $this->actingAs($other)->get(route('diagnostics.show', ['exam' => $id, 'current_team' => $other->currentTeam->slug]))->assertNotFound();
    $this->postJson(route('diagnostics.save', ['exam' => $id, 'current_team' => $other->currentTeam->slug]), $data)->assertNotFound();
});

function personalSettings(): array
{
    return ['goal' => 'both', 'track' => 'both', 'minutes' => 120, 'style' => 'balanced', 'timeline' => '30', 'days' => [1, 3, 5]];
}

test('study plan balances two paths, carries missed work and respects a bounded calendar', function () {
    $this->travelTo(now('Asia/Manila')->next('Monday')->setTime(11, 0));
    $today = StudyHistory::today();
    $day = $today->toDateString();
    $this->get(route('plan.show'))->assertOk();
    $this->post(route('plan.save'), personalSettings())->assertRedirect(route('plan.show'));
    $response = $this->get(route('plan.show'))->assertOk();
    $schedule = $response->viewData('schedule');
    expect($schedule['remaining'])->toBeGreaterThan($schedule['scheduled'])
        ->and(array_unique(array_column($schedule['days'][$day], 'track')))->toContain('laravel', 'python');
    foreach ($schedule['days'] as $date => $blocks) {
        expect(CarbonImmutable::parse($date)->dayOfWeekIso)->toBeIn([1, 3, 5])
            ->and(array_sum(array_column($blocks, 'minutes')))->toBeLessThanOrEqual(120);
    }
    $key = $schedule['days'][$day][0]['key'];
    $this->post(route('plan.adjust'), ['action' => 'defer', 'key' => 'bad', 'until' => $today->addDay()->toDateString()])->assertStatus(422);
    $this->post(route('plan.adjust'), ['action' => 'defer', 'key' => $key, 'until' => $today->addDay()->toDateString()])->assertRedirect();
    $new = $this->get(route('plan.show'))->assertOk()->viewData('schedule');
    expect(array_column($new['days'][$day], 'key'))->not->toContain($key);
    $this->travel(4)->days();
    $future = $this->get(route('plan.show'))->assertOk()->viewData('schedule');
    expect(array_column($future['days'][$today->addDays(4)->toDateString()], 'key'))->toContain($key);
    $this->post(route('plan.save'), ['minutes' => 900, 'days' => [8]] + personalSettings())->assertSessionHasErrors(['minutes', 'days.0']);
    $this->actingAs(User::factory()->create())->get(route('plan.show'))->assertViewHas('plan', null);
});

test('daily sessions preserve history across plan changes and share one capped clock across tabs', function () {
    $this->travelTo(now('Asia/Manila')->next('Monday')->setTime(11, 0));
    $day = StudyHistory::today()->toDateString();
    $this->post(route('plan.save'), personalSettings())->assertRedirect();
    $this->get(route('dashboard'))->assertOk()->assertSee('Start today');
    $this->get(route('daily.show'))->assertOk()->assertSee('Learning objectives');
    $act = fn ($action, $revision, $data = []) => $this->post(route('daily.save'), ['action' => $action, 'revision' => $revision, 'day' => $day] + $data);
    $act('start', 0)->assertRedirect();
    $this->get(route('daily.show'))->assertOk()->assertSee('Session summary');
    $act('start', 0)->assertStatus(409);
    $pulse = fn ($credit) => $this->postJson(route('study.pulse'), ['seconds' => 15])->assertOk()->assertJson(['credited' => $credit]);
    $this->travel(10)->seconds();
    $pulse(10);
    $pulse(0);
    $this->travel(1)->minute();
    $pulse(0);
    $act('skip', 1, ['block' => 0])->assertStatus(422);
    $act('done', 1, ['block' => 0])->assertRedirect();
    $act('pause', 1)->assertStatus(409);
    $act('pause', 2)->assertRedirect();
    $this->travel(10)->seconds();
    $pulse(10);
    $act('resume', 3)->assertRedirect();
    $act('reflect', 4, ['reflection' => 'Review the loop bounds'])->assertRedirect();
    $this->post(route('plan.save'), ['minutes' => 15] + personalSettings())->assertRedirect();
    $session = $this->learner->dailySessions()->sole();
    expect($session->seconds)->toBe(10)->and($session->blocks[0]['status'])->toBe('done')
        ->and($session->revision)->toBe(6)->and($this->learner->progress()->count())->toBe(0)
        ->and($this->learner->rewards()->count())->toBe(0);
    $this->post(route('plan.adjust'), ['action' => 'pause'])->assertRedirect();
    $act('resume', 7)->assertStatus(409);
    $this->post(route('plan.adjust'), ['action' => 'resume'])->assertRedirect();
    $act('end', 8)->assertRedirect();
    $act('resume', 9)->assertStatus(409);
    $this->travel(1)->day();
    $this->get(route('daily.show', compact('day')))->assertOk()->assertSee('Review the loop bounds');
    $act('start', 0)->assertSessionHasErrors('day');
    $this->actingAs(User::factory()->create())->get(route('daily.show', compact('day')))->assertNotFound();
});

test('real lesson exercise and quiz results appear in the active daily window', function () {
    $today = StudyHistory::today();
    $this->post(route('plan.save'), ['goal' => 'laravel', 'days' => [$today->dayOfWeekIso]] + personalSettings())->assertRedirect();
    $this->post(route('daily.save'), ['day' => $today->toDateString(), 'action' => 'start', 'revision' => 0])->assertRedirect();
    $this->put(route('lessons.exercise', ['lesson' => 'first-page', 'task' => 'first']), ['source' => '<p>My first practice</p>'])->assertSessionHasNoErrors();
    $quiz = Lesson::whereSlug('first-page')->firstOrFail()->assessment;
    Livewire\Livewire::test(KnowledgeCheck::class, ['assessment' => $quiz])
        ->set('answers', array_column($quiz->questions, 'answer'))->call('submit')->assertSet('score', 10);
    $this->put(route('lessons.progress', ['lesson' => 'first-page']), ['completed' => 1])->assertSessionHasNoErrors();
    $summary = $this->get(route('daily.show'))->assertOk()->viewData('summary');
    expect($summary['xp'])->toEqual(40)->and($summary['questions'])->toEqual(10)
        ->and($summary['correct'])->toEqual(10)->and($summary['incorrect'])->toEqual(0)
        ->and($this->learner->submissions()->count())->toBe(1);
    $this->post(route('plan.adjust'), ['action' => 'regenerate'])->assertRedirect();
    expect(array_column($this->learner->dailySessions()->sole()->blocks, 'lesson'))->not->toContain('first-page');
});

test('offline help uses the current lesson, respects locks and stays out of independent drills', function () {
    $this->get(route('lessons.show', ['lesson' => 'model-many']))->assertDontSee('data-assistant', false);
    $this->learner->forceFill(['free_study' => true])->save();
    foreach (['model-many' => 'sales.store_id', 'py-group-summary' => 'dropna=False'] as $slug => $term) {
        $unit = Lesson::whereSlug($slug)->sole();
        $this->get(route('lessons.show', ['lesson' => $slug]))->assertOk()->assertSee($term)->assertSee('Give me a hint')->assertSee('Programming dictionary');
        $this->get(route('activities.show', ['assessment' => $unit->assessment->slug]))->assertOk()->assertSee('data-assistant', false);
        $this->get(route('coding.show', ['kind' => 'lesson', 'ref' => $slug, 'task' => 'guided']))->assertOk()->assertSee($term);
    }
    $this->get(route('coding.show', ['kind' => 'drill', 'ref' => 'orders', 'task' => 'independent']))->assertOk()->assertDontSee('data-assistant', false);
});

test('interview banks are distinct, private and timed with only self review', function () {
    $questions = [];
    foreach (array_keys(InterviewController::TRACKS) as $key) {
        $items = File::json(resource_path("interviews/$key.json"));
        expect($items)->toHaveCount(50)->and(array_unique(array_column($items, 'type')))->toHaveCount(10);
        $questions = array_merge($questions, $items);
    }
    expect(array_unique(array_column($questions, 'prompt')))->toHaveCount(300)
        ->and(array_diff(array_column($questions, 'lesson'), Lesson::pluck('slug')->all()))->toBeEmpty();
    $this->get(route('interviews.index'))->assertOk();
    $options = ['track' => 'python', 'mode' => 'defense', 'level' => 'advanced', 'count' => 2, 'minutes' => 1];
    $this->post(route('interviews.start'), ['count' => 4] + $options)->assertSessionHasErrors('count');
    $this->post(route('interviews.start'), $options)->assertRedirect();
    $interview = $this->learner->interviews()->sole();
    $url = route('interviews.show', compact('interview'));
    $this->get($url)->assertOk()->assertDontSee($interview->paper[0]['answer']);
    $draft = ['revision' => 0, 'action' => 'save', 'answers' => ['My original explanation', 'My example']];
    $this->postJson($url, $draft)->assertOk()->assertJsonPath('revision', 1);
    $this->postJson($url, $draft)->assertConflict();
    $this->travel(61)->seconds();
    $this->postJson($url, ['answers' => ['late', 'change'], 'revision' => 1] + $draft)->assertOk()->assertJsonPath('ended', true);
    $this->get($url)->assertOk()->assertSee('My original explanation')->assertSee($interview->paper[0]['answer']);
    $this->post($url, ['revision' => 1, 'action' => 'review', 'reflection' => 'Practice decision evidence.'])->assertRedirect();
    $this->get($url)->assertSee('Practice decision evidence.');
    $this->post(route('interviews.start'), ['minutes' => 0, 'mode' => 'mock'] + $options)->assertRedirect();
    $row = $this->learner->interviews()->latest('id')->first();
    $this->postJson(route('interviews.save', ['interview' => $row]), ['action' => 'finish'] + $draft)->assertJsonPath('ended', true);
    expect($this->learner->rewards()->count())->toBe(0);
    $this->actingAs(User::factory()->create())->get(route('interviews.show', compact('interview')))->assertNotFound();
});

test('skill matrix separates self checks, knowledge, reviewed work and previously seen cases', function () {
    $user = $this->learner;
    $matrix = app(SkillMatrix::class);
    $rows = $this->get(route('skills'))->assertOk()->viewData('rows');
    expect($rows)->toHaveCount(39);
    foreach (SkillMatrix::WEB + SkillMatrix::ANALYTICS as $label => $slugs) {
        expect($rows[$label]['level'])->toBe('Not Started')->and($rows[$label]['anchors'])->toHaveCount(count(explode(' ', $slugs)));
    }
    $other = User::factory()->create();
    foreach (['py-duplicate-proof' => ['digos', 'Data cleaning', false], 'py-join-keys' => ['orders', 'Data integration', true]] as $slug => [$ref,$skill,$seen]) {
        $lesson = Lesson::whereSlug($slug)->sole();
        $user->progress()->create(['lesson_id' => $lesson->id, 'completed_at' => now()]);
        expect($matrix->rows($user)[$skill]['level'])->toBe('Learning');
        $user->submissions()->create(['lesson_id' => $lesson->id, 'task' => 'debug', 'source' => 'Local correction', 'verified' => true]);
        $user->attempts()->create(['assessment_id' => $lesson->assessment->id, 'answers' => [], 'score' => 8, 'total' => 10]);
        expect($matrix->rows($user)[$skill]['level'])->toBe('Developing');
        $context = "drill/$ref/exam/$ref-v1";
        if ($seen) {
            $user->codingVisits()->create(['context' => "drill/$ref/follow/$ref-v1", 'generation' => 1, 'reference_at' => now()]);
        }
        $user->codingVisits()->create(compact('context') + ['generation' => 1]);
        $work = $user->codingWorkspaces()->create(compact('context') + ['track' => 'python', 'source' => 'print(1)', 'title' => 'Evidence', 'deadline' => now()->addMinutes(30), 'submitted_at' => now()]);
        $check = $work->checks()->create(['source' => 'evidence', 'output' => '{}', 'submitted' => true, 'generation' => 1, 'matched' => true, 'feedback' => '[]', 'hints' => 0]);
        $review = $check->review()->create(['reviewer_id' => $other->id, 'ticket' => (string) Str::uuid()]);
        $review->forceFill(['finalized_at' => now(), 'score' => 100, 'decisions' => array_fill_keys(['workflow', 'method', 'evidence', 'decision'], 'demonstrated')])->save();
        expect($matrix->rows($user)[$skill]['level'])->toBe($seen ? 'Proficient' : 'Independently Verified');
    }
    expect($matrix->rows($other)['Data cleaning']['level'])->toBe('Not Started');
});

test('observed practicals require a fresh brief, consent, separate reviewer, live change and theory', function () {
    $learner = $this->learner;
    $team = $learner->currentTeam;
    $reviewer = User::factory()->create();
    $peer = User::factory()->create();
    foreach ([$reviewer, $peer] as $member) {
        $team->members()->attach($member, ['role' => 'member']);
    }
    $learner->switchTeam($team);
    $url = route('practicals.index');
    config(['adaptive.reviewer' => $learner->id]);
    $this->get($url)->assertOk()->assertViewHas('invite', null);
    config(['adaptive.reviewer' => $reviewer->id]);
    $invite = $this->get($url)->assertOk()->viewData('invite');
    $skill = 'SQL';
    $matrix = app(SkillMatrix::class);
    $lesson = Lesson::whereSlug('sql-filter')->sole();
    $this->postJson($invite, ['skill' => 'Unpublished', 'consent' => 1])->assertUnprocessable();
    $this->postJson($invite, compact('skill'))->assertUnprocessable();
    $data = compact('skill') + ['consent' => 1, 'score' => 100, 'user_id' => $peer->id];
    $decisions = array_fill_keys(array_keys(SkillChallenge::CRITERIA), 'yes');
    $review = ['action' => 'review', 'decisions' => $decisions, 'feedback' => 'I observed a live query and changed the grouping rule to handle branch returns.'];
    $original = 'At Matina Grocer, reconcile daily net receipts in SQL for a branch that processed several returns. Show transactions on both sides of midnight and justify the business date.';
    $first = 'I grouped daily receipts by business date and summed signed amounts. The sample totals of 180 and 240 pesos reconcile with the ledger. <script>example</script>';
    foreach ([1, 0] as $assisted) {
        $this->actingAs($learner)->post($invite, $data)->assertRedirect();
        $this->post($invite, $data)->assertRedirect();
        $row = $learner->skillChallenges()->whereNull('closed_at')->sole();
        $update = route('practicals.update', ['challenge' => $row]);
        $brief = $assisted ? $original : 'Compare deliveries to orders with no matching invoices using SQL. Keep empty orders visible and prove that split payments do not inflate the branch total.';
        $issue = ['action' => 'issue', 'original' => 1, 'brief' => $brief];
        $this->post($update, $issue)->assertStatus(409);
        $this->actingAs($peer)->post($update, $issue)->assertNotFound();
        $this->actingAs($reviewer)->get($url)->assertOk()->assertSee('Issue once');
        if (! $assisted) {
            $this->postJson($update, ['brief' => strtoupper($original)] + $issue)->assertUnprocessable();
        }
        $this->post($update, $issue)->assertRedirect();
        $this->actingAs($learner)->get($url)->assertDontSee($brief);
        $this->post($update, ['action' => 'start'])->assertRedirect();
        $this->get($url)->assertSee($brief);
        $this->post($update, ['action' => 'start'])->assertStatus(409);
        $submit = ['action' => 'submit', 'evidence' => $first, 'consent' => 1, 'assisted' => $assisted];
        if (! $assisted) {
            $this->postJson($update, $submit)->assertUnprocessable();
            $submit['evidence'] = 'I preaggregated the invoice rows to one per order and used a left join. My control order has no invoices and a second order has three. No orders were dropped.';
        }
        $this->post($update, $submit)->assertRedirect();
        $this->post($update, $submit)->assertStatus(409);
        $this->post($update, $review)->assertStatus(409);
        $this->actingAs($peer)->get($url)->assertDontSee($brief);
        $this->post($update, $review)->assertNotFound();
        $this->actingAs($reviewer)->get($url)->assertOk()->assertSee($submit['evidence'])->assertDontSee('<script>example</script>', false);
        $marks = $review;
        if ($assisted) {
            $this->postJson($update, $review)->assertUnprocessable();
            $marks['decisions']['independent'] = 'no';
        }
        $this->post($update, $marks)->assertRedirect();
        $this->post($update, $review)->assertNotFound();
        $this->actingAs($learner)->get($url)->assertSee($marks['feedback']);
        if ($assisted) {
            expect($matrix->rows($learner)[$skill]['level'])->toBe('Developing');
            $learner->attempts()->create(['assessment_id' => $lesson->assessment->id, 'answers' => [], 'score' => 8, 'total' => 10]);
        }
        expect($matrix->rows($learner)[$skill]['level'])->toBe($assisted ? 'Proficient' : 'Independently Verified');
    }
    expect($matrix->rows($learner)['PHP']['level'])->toBe('Not Started');
    $this->post($invite, $data);
    $row = $learner->skillChallenges()->whereNull('closed_at')->sole();
    $this->post(route('practicals.update', ['challenge' => $row]), ['action' => 'withdraw'])->assertRedirect();
    $this->actingAs($reviewer)->get($url)->assertSee('No reviews pending');
});
