<?php

use App\Coding\Independence;
use App\Coding\Results;
use App\Learning\StudyNext;
use App\Models\Assessment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

function digosOutput(): array
{
    $raw = [
        ['T01', 'Digos', 2, 125], ['T02', ' digos ', 1, 100], ['T02', ' digos ', 1, 100],
        ['T03', 'Davao', 3, 80], ['T04', 'Digos', -1, 125], ['T05', 'Davao', 2, null], ['T06', 'Davao', 1, 60],
    ];
    $raw = array_map(fn ($r) => array_combine(['transaction_id', 'branch', 'quantity', 'unit_price'], $r), $raw);
    $clean = array_map(fn ($r) => [...$r, 'branch' => ucfirst(trim($r['branch'])), 'net_sales' => $r['quantity'] * $r['unit_price']], [$raw[6], $raw[4], $raw[3], $raw[1], $raw[0]]);

    return ['version' => 'digos-v1', 'raw' => $raw, 'clean' => $clean, 'review' => [$raw[5] + ['reason' => 'No unit price provided']],
        'totals' => [['branch' => 'Digos', 'net_sales' => 225], ['branch' => 'Davao', 'net_sales' => 300]]];
}

beforeEach(function () {
    $this->student = User::factory()->create();
    $this->actingAs($this->student);
    $this->url = route('coding.show', ['kind' => 'drill', 'ref' => 'digos', 'task' => 'guided']);
    $this->draft = ['code_text' => "    # saved privately\n", 'notes' => 'Refunds reduce net sales.', 'version' => 'digos-v1', 'revision' => 0, 'action' => 'save'];
});

test('Digos persists a draft, rejects stale tabs and checks evidence without granting mastery', function () {
    $this->get($this->url)->assertOk()->assertSee('Digos branch sales')->assertDontSee('₱225')->assertDontSee('T02 was retransmitted');
    $this->putJson($this->url, $this->draft)->assertOk()->assertJsonPath('revision', 1);
    $this->putJson($this->url, $this->draft)->assertConflict();
    $this->get($this->url)->assertSee('saved privately');
    $doc = digosOutput();
    $doc['clean'][1]['transaction_id'] = 'T88';
    $wrong = [...$this->draft, 'revision' => 1, 'action' => 'check', 'output' => json_encode($doc)];
    $this->putJson($this->url, $wrong)->assertOk()->assertJsonPath('matched', false)->assertJsonPath('checks.2.ok', false)->assertJsonPath('checks.6.ok', true)->assertDontSee('₱525');
    $correct = [...$wrong, 'revision' => 2, 'output' => json_encode(digosOutput())];
    $this->putJson($this->url, $correct)->assertOk()->assertJsonPath('matched', true);
    $submit = [...$correct, 'action' => 'submit', 'revision' => 3];
    $this->putJson($this->url, $submit)->assertOk();
    $this->putJson($this->url, $submit)->assertConflict();
    $this->get($this->url)->assertOk()->assertSee('₱225')->assertSee('T02 was retransmitted');
    $work = $this->student->codingWorkspaces()->sole();
    expect($work->source)->toBe($this->draft['code_text'])->and($work->checks()->count())->toBe(3)
        ->and($this->student->rewards()->count())->toBe(0)->and($this->student->attempts()->count())->toBe(0);
    $other = User::factory()->create();
    $this->actingAs($other)->get($this->url)->assertForbidden();
    $this->get(route('coding.show', ['kind' => 'drill', 'ref' => 'digos', 'task' => 'guided']))->assertOk()->assertDontSee('saved privately')->assertDontSee('₱225');
    expect($other->codingWorkspaces()->count())->toBe(0);
});

test('the Digos checks distinguish changed inputs, prices, returns, duplicates and groups', function () {
    $validator = app(Results::class);
    $check = fn ($d) => array_column($validator->inspect(json_encode($d), 'digos-v1'), 'ok');
    $doc = digosOutput();
    $doc['clean'][] = $doc['clean'][3];
    expect($check($doc)[1])->toBeFalse();
    $doc = digosOutput();
    array_splice($doc['clean'], 1, 1);
    $doc['totals'][0]['net_sales'] = 350;
    $doc['raw'][0]['quantity'] = 0;
    $doc['review'][0]['unit_price'] = 0;
    expect($check($doc))->toBe([false, true, false, false, false, false, false]);
    expect(fn () => $validator->inspect('{}', 'digos-v1'))->toThrow(ValidationException::class);
    $this->putJson($this->url, [...$this->draft, 'version' => 'digos-v2'])->assertUnprocessable();
    $this->putJson($this->url, [...$this->draft, 'action' => 'check', 'output' => str_repeat('x', 64001)])->assertUnprocessable();
    $this->putJson($this->url, [...$this->draft, 'action' => 'check', 'output' => '{"version":"digos-v1","raw":"x"}'])->assertUnprocessable();
});

test('case checks accept relabelled clusters and different internally consistent predictions', function () {
    $cases = File::json(resource_path('coding/cases.json'));
    foreach ($cases as $name => $case) {
        $url = route('coding.show', ['kind' => 'drill', 'ref' => $name, 'task' => 'guided']);
        $this->get($url)->assertOk()->assertDontSee('controls')->assertDontSee($case['why']);
        $output = $case['controls'];
        if ($name === 'segments') {
            foreach ($output['clean'] as &$row) {
                $row['kmeans'] = $row['kmeans'] === 0 ? 29 : 17;
            }
            unset($row);
        }
        if ($name === 'churn') {
            foreach ($output['clean'] as &$row) {
                $row['prediction'] = 1;
            }
            unset($row);
            $output['totals'][0]['recall'] = 1;
        }
        $body = [...$this->draft, 'action' => 'check', 'version' => $case['version'], 'output' => json_encode($output)];
        $this->putJson($url, $body)->assertOk()->assertJsonPath('matched', true);
        if ($name === 'segments') {
            $output['clean'][6]['dbscan'] = 1;
        } else {
            $output['totals'] = [];
        }
        $this->putJson($url, [...$body, 'revision' => 1, 'output' => json_encode($output)])->assertJsonPath('matched', false);
    }
});

test('linked exercise work respects access, quiz keys and versioned practice ownership', function () {
    $this->seed();
    $lesson = route('coding.show', ['kind' => 'lesson', 'ref' => 'py-diana', 'task' => 'guided']);
    $this->get($lesson)->assertForbidden();
    $this->student->forceFill(['free_study' => true])->save();
    $this->get($lesson)->assertOk()->assertSee('Return to linked activity');
    $this->get(route('coding.show', ['kind' => 'quiz', 'ref' => 'laravel-basics', 'task' => 'scratch']))->assertOk()->assertDontSee('questions":', false);
    $this->post(route('practice.start', ['activity' => 'B01']), ['mode' => 'independent']);
    $run = $this->student->practiceRuns()->sole();
    $route = fn () => route('coding.show', ['kind' => 'practice', 'ref' => $run->id, 'task' => 'work']);
    $this->get($route())->assertOk()->assertSee('B01-v1')->assertSee('Download learner ZIP')->assertDontSee('reference.zip');
    $this->actingAs(User::factory()->create())->get($route())->assertNotFound();
});

test('a retry keeps submitted work in private history but starts with no prior output', function () {
    $post = [...$this->draft, 'action' => 'submit', 'output' => json_encode(digosOutput())];
    $this->putJson($this->url, $post)->assertOk()->assertJsonPath('points', 60);
    $this->putJson($this->url, [...$this->draft, 'action' => 'retry', 'revision' => 1])->assertOk();
    $this->get($this->url)->assertOk()->assertDontSee('saved privately')->assertDontSee('T02 was retransmitted');
    $this->get(route('coding.history'))->assertOk()->assertSee('saved privately')->assertSee('Attempt 1');
    $this->actingAs(User::factory()->create())->get(route('coding.history'))->assertOk()->assertDontSee('saved privately');
});

test('local project reports remain unverified and path names are fixed', function () {
    $url = route('coding.show', ['kind' => 'project', 'ref' => 'students', 'task' => 'guided']);
    $this->get($url)->assertOk()->assertSee('StudentPolicy.php');
    $data = [...$this->draft, 'action' => 'submit', 'output' => 'PASS from local machine', 'version' => 'students-v1', 'code_text' => '{"invalid":"test"}'];
    $this->putJson($url, $data)->assertUnprocessable();
    $files = File::json(resource_path('coding/students.json'))['starter'];
    $this->putJson($url, [...$data, 'code_text' => json_encode($files)])->assertOk()->assertJsonPath('points', null)->assertJsonPath('matched', null);
    $this->get(route('coding.history'))->assertSee('Unverified');
});

test('review scheduling uses local dates and independent successes with a strict 80 percent boundary', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-31 16:01:00 UTC'));
    $service = app(StudyNext::class);
    $calculate = fn ($scores) => $service->evidence(array_map(fn ($p) => ['percent' => $p, 'date' => '2026-12-30 16:02:00 UTC', 'independent' => true], $scores));
    expect($calculate([60])['limited'])->toBeTrue()
        ->and($calculate([80, 70, 60])['mean'])->toEqual(70)->and($calculate([80, 70, 60])['weak'])->toBeTrue()
        ->and($calculate([80, 80, 80])['weak'])->toBeFalse()
        ->and($calculate([80, 70])['day'])->toBe('2027-01-01')->and($calculate([80, 70])['due'])->toBeTrue()
        ->and($calculate([80, 90])['day'])->toBe('2027-01-03')
        ->and($calculate([80, 90, 100])['day'])->toBe('2027-01-07')
        ->and($calculate([80, 90, 100, 100, 100, 10])['day'])->toBe('2027-01-14')
        ->and($calculate([80, 90, 100, 100, 100, 10])['mean'])->toEqual(94);
});

test('weekly assessment and review use only this path, exclude pending checks and respect single retries', function () {
    $this->seed();
    $route = fn ($track) => route('coding.next', compact('track'));
    $this->get($route('python'))->assertOk()->assertSee('No finalized scores')->assertSee('Daily challenge');
    $weekly = route('coding.weekly', ['track' => 'python']);
    $response = $this->get($weekly)->assertOk();
    $answers = collect($response->viewData('items'))->map(fn ($entry) => (string) $entry['question']['answer'])->all();
    expect($answers)->not->toBeEmpty();
    $this->post($weekly, ['answers' => $answers, 'set' => $response->viewData('key')])->assertOk()->assertSee('Matched '.count($answers));
    $this->putJson($this->url, [...$this->draft, 'action' => 'submit', 'output' => json_encode(digosOutput())])->assertOk();
    $this->get($route('python'))->assertOk()->assertSee('No finalized scores');
    $quiz = Assessment::whereSlug('laravel-basics')->firstOrFail();
    $question = ['prompt' => 'Give the route', 'format' => 'text', 'answer' => '/', 'explanation' => 'Root', 'topic' => 'Missed root'];
    $attempt = $this->student->attempts()->create(['assessment_id' => $quiz->id, 'answers' => ['wrong'], 'questions' => [$question], 'score' => 0, 'total' => 1]);
    $this->get($route('laravel'))->assertOk()->assertSee('Limited evidence')->assertSee('Missed root');
    $this->get($route('python'))->assertOk()->assertDontSee('Missed root')->assertSee('No finalized scores');
    $this->post(route('review.retry', ['attempt' => $attempt, 'index' => 0]), ['answer' => '/'])->assertRedirect();
    $this->get($route('laravel'))->assertOk()->assertDontSee('Missed root')->assertSee('Average 0%');
});

test('exam start is idempotent, all hints and early feedback are blocked and expiry keeps the draft', function () {
    $start = route('coding.exam', ['ref' => 'digos']);
    $exam = route('coding.show', ['kind' => 'drill', 'ref' => 'digos', 'task' => 'exam']);
    $this->get($exam)->assertNotFound();
    $this->post($start)->assertRedirect($exam);
    $work = $this->student->codingWorkspaces()->sole();
    $this->get($exam)->assertOk()->assertDontSee('Reveal hint')->assertDontSee('T02 was retransmitted')->assertDontSee('Check Results');
    $this->putJson($exam, $this->draft)->assertOk();
    $this->travel(2)->minutes();
    $this->post($start)->assertRedirect($exam);
    expect($work->fresh()->deadline->equalTo($work->deadline))->toBeTrue();
    $this->get($this->url)->assertStatus(423);
    $this->putJson($this->url, $this->draft)->assertStatus(423);
    $this->get(route('coding.show', ['kind' => 'drill', 'ref' => 'digos', 'task' => 'independent']))->assertStatus(423);
    $this->putJson($exam, [...$this->draft, 'revision' => 1, 'action' => 'hint'])->assertForbidden();
    $this->putJson($exam, [...$this->draft, 'revision' => 1, 'action' => 'check', 'output' => json_encode(digosOutput())])->assertForbidden();
    $this->travel(29)->minutes();
    $this->putJson($exam, [...$this->draft, 'revision' => 1, 'code_text' => 'changed'])->assertConflict();
    $this->get($exam)->assertOk()->assertSee('Time expired')->assertSee('saved privately')->assertDontSee('T02 was retransmitted');
    $this->putJson($exam, [...$this->draft, 'revision' => 1, 'action' => 'retry'])->assertOk();
    $this->putJson($exam, [...$this->draft, 'revision' => 1, 'action' => 'retry'])->assertConflict();
    expect($work->fresh()->deadline->isFuture())->toBeTrue()->and($work->checks()->sole()->source)->toBe($this->draft['code_text']);
    $body = [...$this->draft, 'revision' => 2, 'action' => 'submit', 'output' => json_encode(digosOutput())];
    $this->putJson($exam, $body)->assertOk();
    $this->putJson($exam, $body)->assertConflict();
    $this->get($exam)->assertSee('T02 was retransmitted');
    $this->get(route('coding.history'))->assertSee('Time expired')->assertSee('Attempt 2');
});

test('coding review requires private consent for a specific submission and can be withdrawn', function () {
    config(['adaptive.reviewer' => 0]);
    $draft = [...$this->draft, 'action' => 'check', 'output' => json_encode(digosOutput())];
    $this->putJson($this->url, $draft)->assertOk();
    $work = $this->student->codingWorkspaces()->sole();
    $this->get(route('coding.evidence', ['check' => $work->checks()->sole()]))->assertNotFound();
    $this->putJson($this->url, [...$draft, 'action' => 'submit', 'revision' => 1])->assertOk();
    $check = $work->checks()->where('submitted', true)->sole();
    $page = route('coding.evidence', compact('check'));
    $this->get($page)->assertOk()->assertSee('No separate reviewer')->assertSee('Self-assessment');
    config(['adaptive.reviewer' => $this->student->id]);
    $this->get($page)->assertDontSee('Request review');
    $reviewer = User::factory()->create();
    $team = $this->student->currentTeam;
    $team->members()->attach($reviewer, ['role' => 'member']);
    config(['adaptive.reviewer' => $reviewer->id]);
    $share = $this->get($page)->assertOk()->assertSee('Request review')->viewData('share');
    $this->post($page, ['consent' => 1])->assertForbidden();
    $this->postJson($share)->assertUnprocessable();
    $this->post($share, ['consent' => 1])->assertRedirect();
    $this->post($share, ['consent' => 1])->assertConflict();
    $ticket = $check->review->ticket;
    $read = route('coding.read', compact('ticket'));
    $withdraw = route('coding.withdraw', compact('check', 'ticket'));
    $this->get($read)->assertForbidden();
    $this->actingAs($reviewer)->get($page)->assertNotFound();
    $this->get($read)->assertOk()->assertSee('saved privately')->assertDontSee('T02 was retransmitted');
    $this->delete($withdraw)->assertNotFound();
    $this->get(route('coding.read', ['current_team' => $reviewer->personalTeam()->slug, 'ticket' => $ticket]))->assertNotFound();
    $this->actingAs($this->student)->delete($withdraw)->assertRedirect();
    $this->actingAs($reviewer)->get($read)->assertNotFound();
    $this->actingAs($this->student)->post($share, ['consent' => 1])->assertRedirect();
    $next = $check->fresh()->review->ticket;
    expect($next)->not->toBe($ticket);
    $this->delete($withdraw)->assertConflict();
    $this->post(route('coding.exam', ['ref' => 'digos']))->assertRedirect();
    $this->get($page)->assertStatus(423);
    $newLink = route('coding.read', ['ticket' => $next]);
    $this->actingAs($reviewer)->post(route('coding.exam', ['ref' => 'digos']))->assertRedirect();
    $this->get($newLink)->assertNotFound();
    $this->travel(31)->minutes();
    $this->get($newLink)->assertOk();
    $team->members()->detach($this->student);
    $this->get($newLink)->assertNotFound();
});

test('coding reviews are scored on the server, preserve snapshots and award one independent mastery event', function () {
    $reviewer = User::factory()->create();
    $team = $this->student->currentTeam;
    $team->members()->attach($reviewer, ['role' => 'member']);
    config(['adaptive.reviewer' => $reviewer->id]);
    $this->student->switchTeam($team);
    $url = route('coding.show', ['kind' => 'drill', 'ref' => 'digos', 'task' => 'independent']);
    $plan = route('coding.next', ['track' => 'python']);
    $draft = [...$this->draft, 'action' => 'submit', 'output' => json_encode(digosOutput()), 'code_text' => '<b>untrusted</b>'];
    $inbox = route('coding.inbox');
    foreach ([0, 2] as $revision) {
        if ($revision) {
            $this->putJson($url, [...$draft, 'action' => 'retry', 'revision' => 1])->assertOk();
        }
        $this->putJson($url, [...$draft, 'revision' => $revision])->assertOk();
        $check = $this->student->codingWorkspaces()->sole()->checks()->latest('id')->firstOrFail();
        $page = route('coding.evidence', compact('check'));
        $share = $this->get($page)->viewData('share');
        $this->post($share, ['consent' => 1])->assertRedirect();
        $ticket = $check->review->ticket;
        $grade = route('coding.grade', compact('ticket'));
        $this->post($grade)->assertForbidden();
        $this->actingAs($reviewer)->get($inbox)->assertOk()->assertSee('Digos branch');
        $this->get($grade)->assertOk()->assertDontSee('<b>untrusted</b>', false);
        $this->postJson($grade, ['score' => 100])->assertUnprocessable();
        $data = ['decisions' => array_fill_keys(['workflow', 'method', 'decision', 'evidence'], 'partial'), 'score' => 100, 'advice' => 'Explain the effect of returns. <script>unsafe()</script>'];
        $this->postJson($grade, [...$data, 'decisions' => [...$data['decisions'], 'other' => 'partial']])->assertUnprocessable();
        $this->postJson($grade, [...$data, 'decisions' => [...$data['decisions'], 'method' => '10']])->assertUnprocessable();
        $this->post($grade, $data)->assertRedirect($inbox);
        $this->post($grade, $data)->assertNotFound();
        $this->get($grade)->assertNotFound();
        $this->actingAs($this->student)->get($page)->assertOk()->assertSee('Final 80/100')->assertSee('Explain the effect')->assertDontSee('<script>unsafe()', false);
        $this->get($url)->assertOk()->assertSee('Read reviewer feedback');
        $this->get($plan)->assertOk()->assertSee('Average 80%')->assertSee('Limited evidence');
        $this->get(route('coding.next', ['track' => 'laravel']))->assertDontSee('Average 80%');
        expect($this->student->rewards()->sole()->points)->toBe(20)->and($check->fresh()->source)->toBe($draft['code_text']);
    }
    $this->get(route('coding.history'))->assertSee('Final 80/100')->assertSee('Attempt 2');
});

test('five assistance levels isolate drafts, reference exposure, active time and output corrections', function () {
    $this->get(route('coding.independence'))->assertOk()->assertViewHas('mode', 'follow');
    $url = fn ($ref, $task) => route('coding.show', ['kind' => $ref === 'students' ? 'project' : 'drill', 'ref' => $ref, 'task' => $task]);
    foreach (array_keys(Independence::CASES) as $ref) {
        foreach (array_keys(Independence::LEVELS) as $task) {
            $cfg = $this->get($url($ref, $task))->assertOk()->viewData('config');
            if ($ref === 'students') {
                expect(array_keys(json_decode($cfg['starter'], true)))->toEqual($cfg['files']);
            } elseif ($task === 'complete') {
                expect($cfg['starter'])->toContain('____');
            } elseif (Independence::unaided($task)) {
                expect($cfg['starter'])->toBe('');
            }
            if ($task === 'professional') {
                expect($cfg['available'])->toBe(0);
            }
        }
    }
    $target = $url('digos', 'independent');
    $visit = $this->student->codingVisits()->where('context', 'drill/digos/independent/digos-v1')->sole();
    $this->postJson(route('study.pulse'), ['visit' => $visit->id, 'seconds' => 0])->assertOk();
    $this->travel(8)->seconds();
    $this->postJson(route('study.pulse'), ['visit' => $visit->id, 'seconds' => 10])->assertOk();
    $doc = digosOutput();
    $doc['totals'][0]['net_sales'] = -100;
    $this->putJson($target, ['action' => 'check', 'output' => json_encode($doc)] + $this->draft)->assertOk()->assertJsonPath('matched', false);
    $this->putJson($target, ['action' => 'submit', 'revision' => 1, 'output' => json_encode(digosOutput())] + $this->draft)->assertOk();
    $this->putJson($url('digos', 'professional'), ['action' => 'submit', 'output' => json_encode(digosOutput())] + $this->draft)->assertStatus(422);
    $this->get($target)->assertOk();
    $this->get(route('coding.independence'))->assertViewHas('references', 8)->assertViewHas('seconds', 8)
        ->assertViewHas('corrections', 1)->assertViewHas('errors', 1)->assertViewHas('stats', fn ($s) => $s['unaided']['passed'] === 1);
    $this->actingAs(User::factory()->create())->postJson(route('study.pulse'), ['visit' => $visit->id, 'seconds' => 10])->assertNotFound();
    $this->get(route('coding.independence'))->assertViewHas('references', 0)->assertViewHas('checked', 0);
});
