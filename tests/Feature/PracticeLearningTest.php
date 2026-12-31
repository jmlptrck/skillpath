<?php

use App\Models\User;
use App\Practice\Assessment;
use App\Practice\Catalog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->seed();
    $this->learner = User::factory()->create();
    $this->actingAs($this->learner);
    $this->post(route('practice.start', ['activity' => 'B01']), ['mode' => 'guided'])->assertRedirect();
    $this->run = $this->learner->practiceRuns()->sole();
    $this->brief = app(Catalog::class)->brief($this->run);
    $zip = new ZipArchive;
    $zip->open(app(Catalog::class)->directory($this->run).'/reference.zip');
    $this->csv = $zip->getFromName('cleaned_dataset.csv');
    $zip->close();
});

test('guided practice download, hint, saved draft, grading, history, rewards and retry', function () {
    $this->get(route('practice.dashboard'))->assertOk()->assertSee('Continue practice');
    $this->get(route('practice.browse', ['q' => 'CSV']))->assertOk()->assertSee('Importing CSV Files');
    $this->post(route('practice.bookmark', ['activity' => 'B01']), ['save' => 1])->assertRedirect();
    $this->get(route('practice.browse', ['saved' => 1]))->assertSee('Remove bookmark');
    $this->get(route('practice.show', ['run' => $this->run]))->assertOk()->assertDontSee('15725')->assertSee('Reveal hint 1');
    $this->get(route('practice.download', ['run' => $this->run, 'file' => 'reference_solution.ipynb']))->assertForbidden();
    $archive = $this->get(route('practice.download', ['run' => $this->run, 'file' => 'learner.zip']))->assertOk()->assertDownload('B01-learner.zip');
    $zip = new ZipArchive;
    $zip->open($archive->baseResponse->getFile()->getPathname());
    expect($zip->numFiles)->toBe(6)->and($zip->locateName('reference_solution.ipynb'))->toBeFalse();
    $zip->close();
    $this->get(route('practice.download', ['run' => $this->run, 'file' => 'raw_dataset.csv']))->assertDownload('raw_dataset.csv');
    $answers = array_map('strval', $this->brief['answers']);
    $this->post(route('practice.hint', ['run' => $this->run, 'step' => 0]), ['answers' => $answers])->assertRedirect();
    $this->get(route('practice.show', ['run' => $this->run]))->assertOk()->assertSee('Reveal hint 2');
    expect($this->run->fresh()->draft['answers'])->toBe($answers);
    $this->post(route('study.pulse'), ['practice' => $this->run->id, 'seconds' => 0])->assertOk();
    $this->travel(10)->seconds();
    $this->post(route('study.pulse'), ['practice' => $this->run->id, 'seconds' => 15])->assertJson(['credited' => 10]);
    $this->get(route('practice.dashboard'))->assertSee('10 sec');
    $rows = explode("\n", trim($this->csv));
    $reordered = array_shift($rows)."\n".implode("\n", array_reverse($rows));
    foreach ([1, 2] as $attempt) {
        $run = $this->learner->practiceRuns()->latest('id')->first();
        $this->post(route('practice.submit', ['run' => $run]), [
            'answers' => $answers, 'table' => UploadedFile::fake()->createWithContent('result.csv', $reordered),
            'code' => UploadedFile::fake()->createWithContent('practice.py', 'raise RuntimeError("never execute")'),
            'decision' => '<script>alert(1)</script>', 'score' => 0,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('practice.show', ['run' => $run]))->assertOk()->assertSee('100/100')->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('practice.download', ['run' => $run, 'file' => 'reference.zip']))->assertDownload();
        $this->get(route('practice.download', ['run' => $run, 'file' => 'code.py']))->assertDownload();
        $this->post(route('practice.submit', ['run' => $run]))->assertNotFound();
        if ($attempt === 1) {
            $this->post(route('practice.start', ['activity' => 'B01']), ['mode' => 'independent'])->assertRedirect();
        }
    }
    expect($this->learner->rewards()->sum('points'))->toBe(50);
    expect($this->learner->achievements()->where('name', 'Dataset Explorer')->exists())->toBeTrue();
    $this->get(route('practice.dashboard'))->assertOk()->assertSee('100%');
    $this->post(route('logout'));
    $this->get(route('practice.show', ['run' => $this->run]))->assertRedirect();
    $this->actingAs($this->learner->fresh())->get(route('practice.history'))->assertOk()->assertSee('100%');
});

test('practice protects private runs, rejects invalid data and grades incorrect work from the server', function () {
    $other = User::factory()->create();
    $this->actingAs($other)->get(route('practice.show', ['run' => $this->run]))->assertNotFound();
    $this->get(route('practice.download', ['run' => $this->run, 'file' => 'learner.zip']))->assertNotFound();
    $this->post(route('practice.submit', ['run' => $this->run]))->assertNotFound();
    $this->actingAs($this->learner);
    $this->learner->switchTeam($this->learner->currentTeam);
    $answers = array_fill(0, 8, '999');
    foreach (["abc,def\n=1,2", "x,x\n1,2", "a,b\n1,2,3"] as $bad) {
        $this->post(route('practice.submit', ['run' => $this->run]), ['answers' => $answers, 'table' => UploadedFile::fake()->createWithContent('a.csv', $bad)])->assertRedirect()->assertSessionHasErrors('table');
    }
    $this->post(route('practice.submit', ['run' => $this->run]), ['answers' => $answers, 'table' => UploadedFile::fake()->createWithContent('a.csv', "wrong,headers\n1,2"), 'score' => 100, 'user_id' => $other->id])->assertSessionHasNoErrors();
    expect($this->run->fresh()->score)->toBe(0)->and($this->learner->rewards()->count())->toBe(0);
    $this->get(route('practice.history', ['mistakes' => 1]))->assertSee('0%');
    $this->get(route('practice.show', ['run' => $this->run]))->assertSee('Missing fields include');
    $this->post(route('practice.start', ['activity' => 'B01']), ['mode' => 'independent'])->assertRedirect();
    $independent = $this->learner->practiceRuns()->latest('id')->first();
    $this->post(route('practice.hint', ['run' => $independent, 'step' => 0]))->assertNotFound();
});

test('generated cases reproduce, isolate references and enforce server limits', function () {
    $this->get(route('practice.generator'))->assertOk()->assertSee('Healthcare operations');
    $config = ['size' => 100, 'industry' => 'Logistics', 'seed' => 0, 'difficulty' => 'Intermediate', 'custom' => 1, 'rates' => ['duplicate' => 5, 'missing' => 3]];
    $this->post(route('practice.generate'), [...$config, 'size' => 50001])->assertSessionHasErrors('size');
    $this->post(route('practice.generate'), [...$config, 'rates' => ['duplicate' => 75, 'missing' => 50]])->assertSessionHasErrors('rates');
    $this->post(route('practice.generate'), [...$config, 'rates' => ['bad' => 1]])->assertSessionHasErrors('rates');
    $this->post(route('practice.generate'), $config)->assertSessionHasNoErrors()->assertRedirect();
    $run = $this->learner->practiceRuns()->latest('id')->first();
    expect($run->mode)->toBe('generator')->and($run->seed)->toEqual(0);
    $this->get(route('practice.show', ['run' => $run]))->assertOk()->assertSee('Logistics');
    $url = fn ($file) => route('practice.generated', ['run' => $run, 'file' => $file]);
    $csv = $this->get($url('raw_dataset.csv'))->assertOk()->streamedContent();
    expect($csv)->toBe($this->get($url('raw_dataset.csv'))->streamedContent());
    $this->get($url('reference.zip'))->assertForbidden();
    $this->get($url('private.json'))->assertNotFound();
    $this->post(route('practice.regenerate', ['run' => $run]))->assertRedirect();
    expect($this->learner->practiceRuns()->latest('id')->first()->seed)->not->toEqual(0);
    $this->post(route('practice.review', ['run' => $run]), ['findings' => 'Check unmatched freight before closing the month.'])->assertRedirect();
    $this->get($url('reference.zip'))->assertDownload('reference.zip');
    $this->get($url('raw_dataset.xlsx'))->assertDownload('raw_dataset.xlsx');
    $other = User::factory()->create();
    $this->actingAs($other)->get($url('raw_dataset.csv'))->assertNotFound();
});

test('every published practice reference earns all points and clean output never leaks to the learner pack', function () {
    $catalog = app(Catalog::class);
    $questions = [];
    $datasets = [];
    foreach ($catalog->all() as $id => $activity) {
        $this->post(route('practice.start', ['activity' => $id]), ['mode' => 'independent'])->assertRedirect();
        $run = $this->learner->practiceRuns()->where('mode', 'independent')->where('activity', $id)->sole();
        $brief = $catalog->brief($run);
        expect($brief['id'])->toBe($id);
        if ($activity['difficulty'] === 'Beginner') {
            expect($brief['count'])->toBeBetween(50, 500)->and(count($brief['tasks']))->toBeBetween(8, 15);
        } else {
            expect($brief['count'])->toBeBetween(500, 2000)->and(count($brief['tasks']))->toBeBetween(15, 25);
        }
        $questions[] = $brief['objective'];
        $zip = new ZipArchive;
        $zip->open($catalog->directory($run).'/learner.zip');
        expect($zip->numFiles)->toBe(6)->and($zip->locateName('cleaned_dataset.csv'))->toBeFalse();
        $datasets[] = hash('sha256', $zip->getFromName('raw_dataset.csv'));
        $zip->close();
        $zip->open($catalog->directory($run).'/reference.zip');
        $csv = $zip->getFromName('cleaned_dataset.csv');
        $zip->close();
        $grade = fn ($input) => app(Assessment::class)->grade($run, array_map('strval', $brief['answers']), UploadedFile::fake()->createWithContent('work.csv', $input))['score'];
        expect($grade($csv))->toBe(100, $id);
        if ($brief['ordered'] ?? false) {
            $lines = explode("\n", trim($csv));
            expect($grade(array_shift($lines)."\n".implode("\n", array_reverse($lines))))->toBeLessThan(100);
        }
        if ($brief['strict'] ?? false) {
            $extra = implode("\n", array_map(fn ($line) => trim($line).',private', explode("\n", trim($csv))));
            expect($grade($extra))->toBeLessThan(80);
        }
        if ($id === 'B04') {
            expect($grade(str_replace(',01,', ',1,', $csv)))->toBeLessThan(100);
        }
    }
    expect($questions)->toBe(array_unique($questions))->and($datasets)->toBe(array_unique($datasets));
});

test('Excel ingestion accepts an ordinary worksheet and rejects renamed non-workbooks', function () {
    $answers = array_map('strval', $this->brief['answers']);
    $this->post(route('practice.submit', ['run' => $this->run]), ['answers' => $answers, 'table' => UploadedFile::fake()->createWithContent('a.xlsx', 'not a zip')])->assertSessionHasErrors('table');
    $xlsx = $this->get(route('practice.download', ['run' => $this->run, 'file' => 'raw_dataset.xlsx']))->streamedContent();
    $this->post(route('practice.submit', ['run' => $this->run]), ['answers' => $answers, 'table' => UploadedFile::fake()->createWithContent('a.xlsx', $xlsx)])->assertRedirect();
    expect($this->run->fresh()->feedback['checks'][8]['correct'])->toBeFalse();
    expect($this->run->fresh()->feedback['checks'][9]['correct'])->toBeTrue();
    expect($this->run->fresh()->feedback['checks'][10]['correct'])->toBeTrue();
});

test('intermediate work requires independent evidence and accepts an equivalent reordered export', function () {
    $this->get(route('practice.browse', ['difficulty' => 'Intermediate', 'topic' => 'Data cleaning']))
        ->assertOk()->assertSee('Cleaning E-Commerce Customer Records')->assertDontSee('Importing CSV Files');
    $this->post(route('practice.start', ['activity' => 'I01']), ['mode' => 'independent'])->assertRedirect();
    $run = $this->learner->practiceRuns()->where('activity', 'I01')->sole();
    $brief = app(Catalog::class)->brief($run);
    $this->get(route('practice.show', ['run' => $run]))->assertOk()->assertSee($brief['decision_prompt'])->assertDontSee('Reveal hint 1');
    $url = route('practice.submit', ['run' => $run]);
    $answers = array_map('strval', $brief['answers']);
    $this->post($url, ['answers' => $answers, 'action' => 'save'])->assertSessionHasNoErrors();
    $this->post($url, ['answers' => $answers])->assertSessionHasErrors(['table', 'code', 'decision', 'recommendation']);
    $zip = new ZipArchive;
    $zip->open(app(Catalog::class)->directory($run).'/reference.zip');
    $lines = explode("\n", trim($zip->getFromName('cleaned_dataset.csv')));
    $zip->close();
    $csv = array_shift($lines)."\n".implode("\n", array_reverse($lines));
    $submission = fn ($cells) => [
        'answers' => $answers,
        'decision' => 'Retain the verified customer records and remove only the documented replays.',
        'recommendation' => 'Review contact permission separately before approving messages.',
        'table' => UploadedFile::fake()->createWithContent('sorted.csv', $csv),
        'code' => UploadedFile::fake()->createWithContent('work.ipynb', json_encode(['nbformat' => 4, 'cells' => $cells])),
    ];
    foreach ([[], [['cell_type' => 'markdown', 'source' => 'analysis']], [['cell_type' => 'code', 'source' => ['# Empty answer']]], [['cell_type' => 'code', 'source' => [[]]]]] as $cells) {
        $this->post($url, $submission($cells))->assertSessionHasErrors('code');
    }
    $this->get(route('practice.download', ['run' => $run, 'file' => 'reference_solution.ipynb']))->assertForbidden();
    $this->post($url, $submission([['cell_type' => 'code', 'source' => ['raise RuntimeError("must never run")']]]))->assertSessionHasNoErrors();
    expect($run->fresh()->score)->toBe(100);
    $this->post($url, ['action' => 'save', 'answers' => array_fill(0, 15, 'changed')])->assertNotFound();
    $this->get(route('practice.download', ['run' => $run, 'file' => 'code.ipynb']))->assertDownload();
    $this->get(route('practice.show', ['run' => $run]))->assertSee($brief['interpretation']);
    expect($run->fresh()->draft['answers'])->toBe($answers);
});

test('a rendered chart is gated until its associated activity is submitted', function () {
    $this->post(route('practice.start', ['activity' => 'B23']), ['mode' => 'guided']);
    $run = $this->learner->practiceRuns()->where('activity', 'B23')->sole();
    $url = route('practice.download', ['run' => $run, 'file' => 'chart.png']);
    $this->get($url)->assertForbidden();
    $this->post(route('practice.submit', ['run' => $run]), [
        'answers' => array_fill(0, 8, '0'),
        'table' => UploadedFile::fake()->createWithContent('wrong.csv', "a,b\n1,2"),
    ])->assertSessionHasNoErrors();
    expect($this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->streamedContent())->toStartWith("\x89PNG");
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $this->get(route('practice.download', ['run' => $run, 'file' => 'chart.png']))->assertNotFound();
});

test('correct answers cannot earn mastery for an incorrect settlement amount', function () {
    $lines = explode("\n", trim($this->csv));
    $lines[1] = preg_replace('/,[^,]*$/', ',999999', $lines[1]);
    $this->post(route('practice.submit', ['run' => $this->run]), [
        'answers' => array_map('strval', $this->brief['answers']),
        'table' => UploadedFile::fake()->createWithContent('wrong.csv', implode("\n", $lines)),
    ])->assertSessionHasNoErrors();
    $run = $this->run->fresh();
    expect($run->score)->toBe(79)->and($run->feedback['uncapped'])->toBe(90)
        ->and($run->feedback['discrepancies'][0])->toContain('posted_php')
        ->and($this->learner->rewards()->count())->toBe(0);
    $this->get(route('practice.show', ['run' => $run]))->assertOk()->assertSee('First mismatched values')->assertSee('DataFrame after step 8');
});
