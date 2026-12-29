<?php

use App\Learning\CourseCatalog;
use App\Learning\Performance;
use App\Livewire\KnowledgeCheck;
use App\Models\Assessment;
use App\Models\Lesson;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->learner = User::factory()->create();
    $this->actingAs($this->learner);
    $this->python = new CourseCatalog('python');
});

test('the toolkit serves one fixed offline runtime check with all 36 investigations', function () {
    $this->get(route('python.toolkit'))->assertOk()->assertSee(route('python.runtime-check'));
    $response = $this->get(route('python.runtime-check'))->assertOk()->assertDownload('SkillPath-Colab-check.ipynb');
    $file = $response->baseResponse->getFile()->getPathname();
    $doc = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    $cases = collect($this->python->manifest()['modules'])->pluck('materials')->flatten()->all();
    expect($doc['nbformat'])->toBe(4)->and($cases)->toHaveCount(36);
    foreach ($cases as $name) {
        expect(file_get_contents($file))->toContain("check_case('$name', exercise");
    }
    $this->get(route('python.runtime-check').'/other.ipynb')->assertNotFound();
});

test('published python readers, case files and assessments match the checked catalog', function () {
    $this->learner->free_study = true;
    $this->learner->save();
    foreach ($this->python->validated() as $slug => $unit) {
        $this->get(route('lessons.show', ['lesson' => $slug]))->assertOk()
            ->assertSee($unit['goal'])->assertSee('Independent exercise 3')->assertSee('Business decision')
            ->assertSee('Dataset workshop')->assertDontSee('index.html');
        expect(Assessment::whereSlug($slug.'-check')->firstOrFail()->questions)->toBe($unit['questions']);
    }
    foreach ($this->python->manifest()['modules'] as $module) {
        foreach ($this->python->downloads($module['number']) as $file => $path) {
            $response = $this->get(route('python.material', ['lesson' => $module['lessons'][0], 'file' => $file]));
            $response->assertOk()->assertDownload($file);
            expect($response->baseResponse->getFile()->getRealPath())->toBe(realpath($path));
        }
    }
    foreach (Assessment::where('slug', 'like', 'py-%')->get() as $assessment) {
        $answers = [];
        foreach ($assessment->questions as $q) {
            $answers[] = $q['keys'] ?? $q['answer'];
        }
        Livewire::test(KnowledgeCheck::class, ['assessment' => $assessment])
            ->assertDontSee($assessment->questions[0]['explanation'])
            ->set('answers', $answers)->call('submit')->assertHasNoErrors()
            ->assertSet('score', count($answers));
    }
});

test('python downloads are allowlisted and follow guided access', function () {
    $this->get(route('python.ferry'))->assertForbidden();
    $url = fn ($lesson, $file) => route('python.material', compact('lesson', 'file'));
    $this->get(route('lessons.show', ['lesson' => 'py-decisions']))->assertSee('Duplicate')->assertSee('Missing')->assertSee('Prepared CSV');
    $this->get($url('py-decisions', 'service-desk.csv'))->assertOk();
    $this->get($url('py-decisions', 'warehouse.csv'))->assertNotFound();
    $this->get($url('py-decisions', 'service-desk.json'))->assertNotFound();
    $this->get($url('first-page', 'module-1.zip'))->assertNotFound();
    $this->get($url('py-interpreter', 'module-2.zip'))->assertForbidden();
    $this->get($url('py-decisions', 'py-series.csv'))->assertNotFound();
    $this->get($url('py-decisions', 'module-8.zip'))->assertNotFound();
    $this->get($url('py-decisions', 'bookstore-checkout.ipynb'))->assertNotFound();
    $this->get($url('py-series', 'py-series.csv'))->assertForbidden();
    $this->get(route('activities.show', ['assessment' => 'py-analytics-exam']))->assertSee('This lesson has a prerequisite');
    $originalTeamUrl = $url('py-decisions', 'service-desk.csv');
    $this->actingAs(User::factory()->create())->get($originalTeamUrl)->assertForbidden();
});

test('pandas examples pair the source CSV with labelled comparisons and preserve a measured zero', function () {
    $this->learner->forceFill(['free_study' => true])->save();
    $this->get(route('lessons.show', ['lesson' => 'py-series']))
        ->assertOk()->assertSee('Download input CSV')->assertSee('Before · 3 rows × 1 column')
        ->assertSee('After · 2 rows × 1 column')->assertSee('Missing')->assertSee('Float64')
        ->assertSee('S3')->assertSee('0.0');
    $this->get(route('lessons.show', ['lesson' => 'py-edit-table']))
        ->assertOk()->assertSee('Added or changed');
});

test('cleaning lessons show review evidence and preserve the published case downloads', function () {
    $this->learner->forceFill(['free_study' => true])->save();
    $this->get(route('lessons.show', ['lesson' => 'py-duplicate-proof']))
        ->assertOk()->assertSee('Before only')->assertSee('Duplicate')->assertSee('P8');
    $this->get(route('lessons.show', ['lesson' => 'py-drop-columns']))
        ->assertOk()->assertSee('Before only')->assertSee('S11');
    $this->get(route('lessons.show', ['lesson' => 'py-cleaning-log']))
        ->assertOk()->assertSee('Added or changed')->assertSee('B2')->assertSee('283');
    $this->get(route('python.material', ['lesson' => 'py-cleaning-log', 'file' => 'module-8.zip']))
        ->assertDownload('module-8.zip');
    expect(Assessment::whereSlug('py-cleaning-exam')->firstOrFail()->questions)->toHaveCount(58);
});

test('integrated order case reconciles receipts and keeps source tables within the module', function () {
    $this->learner->forceFill(['free_study' => true])->save();
    $this->get(route('lessons.show', ['lesson' => 'py-fanout']))
        ->assertOk()->assertSee('order-details.csv')->assertSee('products.csv')->assertSee('customers.csv')
        ->assertSee('450 430 20')->assertSee('100 580');
    $this->get(route('python.material', ['lesson' => 'py-line-economics', 'file' => 'orders.csv']))->assertNotFound();
    $this->get(route('python.material', ['lesson' => 'py-fanout', 'file' => 'products.csv']))->assertDownload('products.csv');
    $this->get(route('lessons.show', ['lesson' => 'py-robust-scale']))->assertOk()->assertSee('23.500');
    $exam = Assessment::whereSlug('py-preparation-exam')->firstOrFail();
    expect($exam->questions)->toHaveCount(50)
        ->and(collect($exam->questions)->pluck('lesson')->unique())->toHaveCount(50);
});

test('offline figures require lesson access and interactive charts run in a sandbox', function () {
    $chart = fn ($lesson) => route('python.chart', compact('lesson'));
    $this->get($chart('py-bar-view'))->assertForbidden();
    $this->learner->forceFill(['free_study' => true])->save();
    $this->get($chart('py-eda-scope'))->assertNotFound();
    $this->get($chart('first-page'))->assertNotFound();
    $this->get($chart('py-bar-view'))->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get($chart('py-interactive'))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Security-Policy', "sandbox allow-scripts; default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src data: blob:; frame-ancestors 'self'");
    $this->get(route('lessons.show', ['lesson' => 'py-interactive']))
        ->assertOk()->assertSee('sandbox="allow-scripts"', false)->assertSee('Cebu rises');
    $this->get(route('python.material', ['lesson' => 'py-bar-view', 'file' => 'module-12.zip']))
        ->assertDownload('module-12.zip');
    $this->get(route('python.material', ['lesson' => 'py-interactive', 'file' => 'py-interactive.html']))
        ->assertNotFound();
    $exam = Assessment::whereSlug('py-exploration-exam')->firstOrFail();
    expect($exam->questions)->toHaveCount(50)
        ->and(collect($exam->questions)->pluck('lesson')->unique())->toHaveCount(20);
    $url = $chart('py-interactive');
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
});

test('predictive modeling exposes the cutoff, split and independent evaluation cases', function () {
    $this->get(route('python.material', ['lesson' => 'py-ml-pipeline', 'file' => 'parcel-times.csv']))->assertForbidden();
    $this->learner->forceFill(['free_study' => true])->save();
    $this->get(route('lessons.show', ['lesson' => 'py-ml-pipeline']))
        ->assertOk()->assertSee('StandardScaler')->assertSee('10.53 1.58');
    $this->get(route('lessons.show', ['lesson' => 'py-confusion-review']))
        ->assertOk()->assertSee('[[3, 2], [1, 2]]')->assertSee('[[87, 4], [4, 25]]');
    $this->get(route('python.material', ['lesson' => 'py-ml-cutoff', 'file' => 'subscription-risk.csv']))->assertNotFound();
    $exam = Assessment::whereSlug('py-prediction-exam')->firstOrFail();
    expect($exam->questions)->toHaveCount(50)
        ->and(collect($exam->questions)->pluck('lesson')->unique())->toHaveCount(20);
});

test('each clustering exam protects its own file and withholds the program through incomplete attempts', function () {
    $url = fn ($assessment) => route('python.laboratory', compact('assessment'));
    $this->get($url('py-kmeans-check'))->assertNotFound();
    $this->get($url('py-retail-clusters-lab'))->assertForbidden();
    $this->learner->forceFill(['free_study' => true])->save();
    foreach (['retail-clusters', 'route-density', 'product-tree', 'member-splits'] as $name) {
        $slug = "py-$name-lab";
        $lab = Assessment::whereSlug($slug)->firstOrFail();
        $this->get($url($slug))->assertDownload("$name.csv");
        $this->get(route('python.material', ['lesson' => 'py-diana', 'file' => "$name.csv"]))->assertNotFound();
        Livewire::test(KnowledgeCheck::class, ['assessment' => $lab])
            ->assertSee("$name.csv")->assertDontSee('Reference solution')
            ->call('submit')->assertHasErrors('answers.1')->assertDontSee('import pandas')
            ->set('answers', array_column($lab->questions, 'answer'))->call('submit')
            ->assertSet('score', 10)->assertSee('Reference solution')->assertSee('import pandas');
    }
    $this->get(route('lessons.show', ['lesson' => 'py-diana']))->assertOk()
        ->assertSee('def diana(X, k)')->assertSee('The first split separates');
    $this->get(route('paths.show', ['path' => 'python']))->assertOk()
        ->assertSee('py-retail-clusters-lab')->assertSee('py-route-density-lab')
        ->assertSee('py-product-tree-lab')->assertSee('py-member-splits-lab');
    $this->get(route('python.chart', ['lesson' => 'py-distance-grid']))->assertNotFound();
    $this->get($url('py-ferry-lab'))->assertDownload('ferry.csv');
    $protected = $url('py-member-splits-lab');
    $this->actingAs(User::factory()->create())->get($protected)->assertForbidden();
});

test('the final business cases retain their source controls and all level exam coverage', function () {
    $this->learner->forceFill(['free_study' => true])->save();
    $this->get(route('lessons.show', ['lesson' => 'py-apriori-search']))
        ->assertOk()->assertSee('0.5 0.833 1.389')->assertSee('50 60 47 -13');
    $this->get(route('lessons.show', ['lesson' => 'py-executive-brief']))
        ->assertOk()->assertSee('900 1000 -100')->assertSee('3.867 0.965 0.932');
    $this->get(route('python.toolkit'))->assertOk()->assertSee('ModuleNotFoundError')->assertSee('Apriori');
    $this->get(route('python.material', ['lesson' => 'py-stock-coverage', 'file' => 'packing-handoff.csv']))->assertNotFound();
    $this->get(route('python.laboratory', ['assessment' => 'py-visayas-ledger-lab']))
        ->assertDownload('visayas-ledger.csv');
    $this->get(route('python.material', ['lesson' => 'py-executive-brief', 'file' => 'visayas-ledger.csv']))
        ->assertNotFound();
    $lab = Assessment::whereSlug('py-visayas-ledger-lab')->firstOrFail();
    Livewire::test(KnowledgeCheck::class, ['assessment' => $lab])
        ->assertDontSee('import pandas')->assertDontSee('Reference solution')
        ->set('answers', array_column($lab->questions, 'answer'))->call('submit')
        ->assertSet('score', 10)->assertSee('Reference solution')->assertSee('import pandas');
    $manifest = $this->python->manifest();
    expect($manifest['modules'])->toHaveCount(18)
        ->and($manifest['completed_levels'])->toHaveCount(8);
    $levels = collect($this->python->exams())->where('scope', 'level');
    expect($levels)->toHaveCount(8);
    foreach ($levels as $level) {
        expect(count($level['questions']))->toBeGreaterThanOrEqual(50);
    }
});

test('the method guide requires reasoning and keeps feedback out of the initial page', function () {
    $this->get(route('python.toolkit'))->assertOk()->assertSee('Which Method Should I Use?')
        ->assertSee('KeyError')->assertDontSee('A forecast uses comparable past Saturdays.');
    $url = route('python.compare', ['case' => 0]);
    $this->post($url, ['method' => 'Predictive analytics'])->assertSessionHasErrors('reason');
    $this->post($url, ['method' => 'Descriptive analytics', 'reason' => 'Use the historical total.'])
        ->assertOk()->assertSee('Reconsider your choice')->assertSee('A forecast uses comparable past Saturdays.');
    $this->get(route('python.toolkit', ['case' => 300]))->assertSessionHasErrors('case');
});

test('the ferry examination withholds the reference until a full graded submission', function () {
    $this->learner->forceFill(['free_study' => true])->save();
    $lab = Assessment::whereSlug('py-ferry-lab')->firstOrFail();
    $this->get(route('python.ferry'))->assertDownload('ferry.csv');
    Livewire::test(KnowledgeCheck::class, ['assessment' => $lab])->call('switchMode')->assertForbidden();
    Livewire::test(KnowledgeCheck::class, ['assessment' => $lab])
        ->assertDontSee('Reference solution')->assertDontSee('import csv')
        ->call('submit')->assertHasErrors('answers.1')
        ->set('answers', array_column($lab->questions, 'answer'))->call('submit')
        ->assertSet('score', 10)->assertSee('Reference solution')->assertSee('import csv');
    $this->get(route('attempts.show', ['attempt' => $this->learner->attempts()->sole()->id]))
        ->assertSee('import csv');
    expect($lab->lesson->masteredBy($this->learner))->toBeFalse();
});

test('python progress, mistakes and rewards survive republishing independently of legacy lessons', function () {
    $lesson = Lesson::whereSlug('py-decisions')->firstOrFail();
    $quiz = $lesson->assessment;
    $answers = array_map(fn ($q) => $q['keys'] ?? $q['answer'], $quiz->questions);
    $component = Livewire::test(KnowledgeCheck::class, ['assessment' => $quiz]);
    $guess = $answers;
    foreach ([7, 8, 9] as $index) {
        $guess[$index] = collect($quiz->questions[$index]['choices'] ?? [])->first(fn ($choice) => $choice !== $answers[$index]) ?? 'wrong';
    }
    $component->set('answers', $guess)->call('submit')->assertSet('score', 7);
    expect(app(Performance::class)->topics($this->learner)->first()['percent'])->toEqual(70);
    $progress = route('lessons.progress', ['lesson' => $lesson->slug]);
    $this->put($progress, ['completed' => 1])->assertSessionHasErrors('completed');
    foreach ([1, 2] as $round) {
        $component->call('retry')->set('answers', $answers)->call('submit')->assertSet('score', 10);
    }
    $this->put($progress, ['completed' => 1])->assertSessionHasNoErrors();
    $this->put(route('lessons.exercise', ['lesson' => $lesson->slug, 'task' => 'third']), ['source' => '<script>alert(42)</script>'])->assertRedirect();
    $this->travel(1)->minute();
    $this->seed();
    expect($lesson->fresh()->updated_at->equalTo($lesson->updated_at))->toBeTrue();
    $this->get(route('lessons.show', ['lesson' => $lesson->slug]))->assertSee('<script>alert(42)</script>')->assertDontSee('<script>alert(42)</script>', false);
    expect($this->learner->attempts()->oldest('id')->first()->questions)->toBe($quiz->questions)
        ->and($this->learner->rewards()->sum('points'))->toBe(40)
        ->and($this->learner->achievements()->pluck('name'))->toContain('First Steps')
        ->and($this->learner->progress()->whereNotNull('completed_at')->count())->toBe(1);
    $this->get(route('lessons.show', ['lesson' => 'py-roles']))->assertSee('Business decision');
    $this->get(route('lessons.show', ['lesson' => 'revenue']))->assertSee('Mark as complete');
});
