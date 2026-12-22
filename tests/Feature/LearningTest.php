<?php

use App\Livewire\KnowledgeCheck;
use App\Models\Assessment;
use App\Models\Attempt;
use App\Models\LearningPath;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Database\Seeders\CurriculumSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(CurriculumSeeder::class);
    $this->learner = User::factory()->create();
    $this->actingAs($this->learner);
});

test('reseeding preserves learner data and stable curriculum keys', function () {
    $lesson = Lesson::firstOrFail();
    LessonProgress::factory()->for($this->learner)->for($lesson)->create();
    Attempt::factory()->for($this->learner)->for(Assessment::firstOrFail())->create();

    $this->seed(CurriculumSeeder::class);

    expect(LearningPath::count())->toBe(2)
        ->and(Lesson::count())->toBe(6)
        ->and(Assessment::count())->toBe(4)
        ->and($lesson->progress()->count())->toBe(1)
        ->and($this->learner->attempts()->count())->toBe(1);
});

test('every published lesson and activity has a working page', function () {
    $this->learner->free_study = true;
    $this->learner->save();
    $this->get(route('roadmap'))->assertOk()->assertSee('Laravel Web Development')->assertSee('Python for Business Analytics');
    foreach (Lesson::all() as $lesson) {
        $this->get(route('lessons.show', ['lesson' => $lesson->slug]))
            ->assertOk()->assertSee($lesson->title)->assertSee('Mark as complete');
    }
    foreach (Assessment::all() as $assessment) {
        $this->get(route('activities.show', ['assessment' => $assessment->slug]))
            ->assertOk()->assertSee($assessment->title)->assertSeeLivewire(KnowledgeCheck::class)
            ->assertDontSee($assessment->questions[0]['explanation']);
    }
});

test('lesson progress is repeatable, reversible and private even between teammates', function () {
    $lesson = Lesson::whereSlug('first-route')->firstOrFail();
    $url = route('lessons.progress', ['lesson' => $lesson->slug]);
    $this->put($url, ['completed' => 'invalid'])->assertSessionHasErrors('completed');
    $this->put($url, ['completed' => 1])->assertRedirect(route('lessons.show', ['lesson' => $lesson->slug]));
    $this->put($url, ['completed' => 1])->assertRedirect();
    expect($this->learner->progress()->count())->toBe(1);
    $this->get(route('paths.show', ['path' => 'laravel']))->assertOk()->assertSee('33%');
    $this->get(route('paths.show', ['path' => 'python']))->assertOk()->assertSee('0%')->assertDontSee('33%');
    $this->get(route('dashboard'))->assertOk()->assertSee('1 of 3 lessons complete')
        ->assertSee('Up next: Read a product from the URL');

    $other = User::factory()->create();
    $team = $this->learner->currentTeam;
    $team->members()->attach($other, ['role' => 'member']);
    $this->actingAs($other)->get(route('dashboard', ['current_team' => $team->slug]))
        ->assertOk()->assertDontSee('1 of 3 lessons complete');

    $this->actingAs($this->learner)->put($url, ['completed' => 0])->assertRedirect();
    expect($this->learner->progress()->first()->completed_at)->toBeNull();
});

test('the last completion leaves a review path', function () {
    Lesson::all()->each(fn ($lesson) => LessonProgress::factory()->for($this->learner)->for($lesson)->create());
    $this->get(route('dashboard'))->assertOk()->assertSee('All lessons complete')->assertSee('100%');
    $this->get(route('roadmap'))->assertOk()->assertSee('Path complete');
});

test('a verified team member is required for lessons, downloads and progress writes', function () {
    $team = $this->learner->currentTeam;
    $download = route('sales.download');
    $progress = route('lessons.progress', ['lesson' => 'first-route']);
    $this->actingAs(User::factory()->create())->get($download)->assertForbidden();
    $this->put($progress, ['completed' => 1])->assertForbidden();
    $this->actingAs(User::factory()->unverified()->create())->get(route('roadmap', ['current_team' => $team->slug]))
        ->assertRedirect(route('verification.notice'));
    auth()->logout();
    $this->get($download)->assertRedirect(route('login'));
    $this->put($progress, ['completed' => 1])->assertRedirect(route('login'));
    expect(LessonProgress::count())->toBe(0);
});

test('quiz validates answers, explains mistakes, and records separate attempts', function () {
    $quiz = Assessment::whereType('quiz')->firstOrFail();
    $answers = array_column($quiz->questions, 'answer');
    Livewire::test(KnowledgeCheck::class, ['assessment' => $quiz])
        ->call('submit')->assertHasErrors(['answers.0'])
        ->set('answers', ['invalid', 'pen', 'routes/product.php'])->call('submit')->assertHasErrors(['answers.0'])
        ->set('answers', [$answers[0], 'product', 'routes/product.php'])->call('submit')
        ->assertHasNoErrors()->assertSet('score', 1)->assertSee($quiz->questions[1]['explanation'])
        ->call('retry')->set('answers', $answers)->call('submit')->assertSet('score', 3);
    expect($this->learner->attempts()->count())->toBe(2);
    $this->get(route('dashboard'))->assertOk()->assertSee('3 / 3');
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertDontSee('3 / 3');
});

test('practice grades values derived from the downloaded dataset', function () {
    $response = $this->get(route('sales.download'))->assertDownload('store-sales.csv');
    $rows = array_map('str_getcsv', file($response->baseResponse->getFile()->getPathname(), FILE_IGNORE_NEW_LINES));
    $columns = array_shift($rows);
    $revenue = collect($rows)->map(fn ($row) => array_combine($columns, $row));
    $amount = fn ($row) => $row['units'] * $row['unit_price'];
    $total = $revenue->sum($amount);
    $north = $revenue->where('region', 'North')->sum($amount);

    Livewire::test(KnowledgeCheck::class, ['assessment' => Assessment::whereType('practice')->firstOrFail()])
        ->set('answers', ['-1', '2.123', 'dollars'])->call('submit')->assertHasErrors(['answers.0', 'answers.1', 'answers.2'])
        ->set('answers', [(string) $total, (string) $north, (string) ($total / count($rows))])
        ->call('submit')->assertHasNoErrors()->assertSet('score', 3);
    expect($this->learner->attempts()->count())->toBe(1);
});
