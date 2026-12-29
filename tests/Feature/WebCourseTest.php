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
    $this->first = Lesson::whereSlug('first-page')->firstOrFail();
});

test('code choices keep literal namespace separators and reject unlisted or repeated answers', function () {
    $question = ['choices' => ['\\', '/', 'echo "x,y";']];
    $accepts = fn ($value, $format) => validator(['item' => $value], [
        'item' => Assessment::answerRules($question + ['format' => $format]),
    ])->passes();
    expect($accepts('\\', 'choice'))->toBeTrue()
        ->and($accepts(['\\', 'echo "x,y";'], 'multi'))->toBeTrue()
        ->and($accepts('x', 'choice'))->toBeFalse()
        ->and($accepts(['/', '/'], 'multi'))->toBeFalse()
        ->and($accepts([['/']], 'multi'))->toBeFalse();
});

test('all published lessons have a matching reader and gradeable practice bank', function () {
    $this->learner->free_study = true;
    $this->learner->save();
    $units = app(CourseCatalog::class)->validated();
    expect(count($units))->toBeGreaterThanOrEqual(30);
    expect(Lesson::where('course', true)->whereRelation('learningPath', 'slug', 'laravel')->count())->toBe(count($units));
    $this->artisan('course:check')->assertSuccessful();
    foreach ($units as $slug => $unit) {
        $response = $this->get(route('lessons.show', ['lesson' => $slug]))
            ->assertOk()->assertSee($unit['title'])->assertSee($unit['goal'])->assertSee('Take knowledge check');
        if ($unit['requires']) {
            $response->assertSee(route('lessons.show', ['lesson' => $unit['requires']]));
        }
        $quiz = Assessment::whereSlug($slug.'-check')->firstOrFail();
        expect($quiz->questions)->toBe($unit['questions']);
        foreach ($quiz->questions as $question) {
            expect(Assessment::correct($question, $question['answer']))->toBeTrue();
            expect(validator(['input' => $question['answer']], ['input' => Assessment::answerRules($question)])->passes())->toBeTrue();
        }
        $this->get(route('activities.show', ['assessment' => $quiz->slug]))
            ->assertOk()->assertSeeLivewire(KnowledgeCheck::class)->assertDontSee($quiz->questions[0]['explanation']);
    }
});

test('guided learners cannot skip the course or bypass its 80 percent mastery threshold', function () {
    $next = route('lessons.show', ['lesson' => 'page-parts']);
    $progress = route('lessons.progress', ['lesson' => 'first-page']);
    $this->get($next)->assertSee('This lesson has a prerequisite');
    $this->get(route('activities.show', ['assessment' => 'page-parts-check']))->assertSee('This lesson has a prerequisite');
    $this->put(route('lessons.exercise', ['lesson' => 'page-parts', 'task' => 'debug']), ['source' => 'guess'])->assertForbidden();
    $this->put($progress, ['completed' => 1])->assertSessionHasErrors('completed');
    $quiz = $this->first->assessment;
    $answers = array_column($quiz->questions, 'answer');
    $guesses = $answers;
    foreach (array_slice($quiz->questions, 0, 3) as $i => $question) {
        $guesses[$i] = collect($question['choices'] ?? [])->first(fn ($value) => $value !== $answers[$i]) ?? 'wrong';
    }
    $check = Livewire::test(KnowledgeCheck::class, ['assessment' => $quiz])
        ->call('submit')->assertHasErrors('answers.0')
        ->set('answers', $guesses)->call('submit')->assertHasNoErrors()->assertSet('score', 7)
        ->assertSee($quiz->questions[0]['incorrect']);
    expect(app(Performance::class)->topics($this->learner)->first()['percent'])->toEqual(70);
    $this->get(route('review'))->assertSee($quiz->questions[0]['explanation']);
    $this->put($progress, ['completed' => 1])->assertSessionHasErrors('completed');
    expect($this->learner->rewards()->count())->toBe(0);
    $guesses[0] = $answers[0];
    $check->call('retry')->set('answers', $guesses)->call('submit')->assertSet('score', 8);
    $this->put($progress, ['completed' => 1])->assertRedirect();
    expect($this->learner->rewards()->sum('points'))->toBe(30);
    $this->get($next)->assertSee('Previous lesson')->assertSee('Guided activity');
    foreach ([1, 2] as $number) {
        $check->call('retry')->set('answers', $answers)->call('submit')->assertSet('score', 10);
        $this->put($progress, ['completed' => 1])->assertRedirect();
    }
    $this->seed();
    expect($this->first->refresh()->masteredBy($this->learner))->toBeTrue()
        ->and($this->learner->rewards()->sum('points'))->toBe(40)
        ->and($this->learner->attempts()->count())->toBe(4)
        ->and($this->learner->achievements()->count())->toBeGreaterThanOrEqual(2);
    $expected = round(100 / $this->first->learningPath->lessons()->count());
    $this->get(route('paths.show', ['path' => 'laravel']))->assertSee('aria-valuenow="'.$expected.'"', false);
    $this->get(route('dashboard'))->assertSee('Up next: Separate page content');
    $other = User::factory()->create();
    expect($this->first->masteredBy($other))->toBeFalse();
    $this->actingAs($other)->get(route('lessons.show', ['lesson' => 'page-parts']))->assertSee('This lesson has a prerequisite');
});

test('exercise attempts are private escaped text, update in place and survive publishing', function () {
    $params = ['lesson' => 'first-page'];
    $url = route('lessons.exercise', $params + ['task' => 'debug']);
    $this->put(route('lessons.exercise', $params + ['task' => 'unknown']))->assertNotFound();
    $this->put($url, ['source' => ''])->assertSessionHasErrors('source');
    $this->put($url, ['source' => 'diagnosis'])->assertRedirect();
    $source = '</textarea><script>alert("private draft")</script>';
    $this->put($url, ['source' => $source, 'verified' => 1])->assertRedirect();
    $this->seed();
    expect($this->learner->submissions()->sole()->source)->toBe($source);
    $this->get(route('lessons.show', $params))->assertSee($source)->assertDontSee($source, false)->assertSee('Self-checked');
    $this->actingAs(User::factory()->create())->get(route('lessons.show', $params))->assertDontSee('private draft');
});

test('new lessons appear in filtered search and the personal library', function () {
    $this->get(route('search', ['path' => 'laravel', 'q' => 'grid-template-columns']))->assertSee('two-dimensional card grid');
    $this->put(route('bookmarks.save', ['kind' => 'lesson', 'id' => $this->first->id]), ['saved' => 1])->assertRedirect();
    $this->get(route('bookmarks'))->assertSee($this->first->title);
    $this->get(route('notes.create', ['lesson' => $this->first->slug]))->assertOk();
    $this->learner->notes()->create(['lesson_id' => $this->first->id, 'body' => 'My markup reminder']);
    $this->get(route('notes', ['q' => $this->first->title]))->assertSee('My markup reminder');
});

test('catalog refuses defective content before it can be published', function (string $path, mixed $value) {
    $catalog = Mockery::mock(CourseCatalog::class, ['laravel'])->makePartial();
    $lesson = app(CourseCatalog::class)->lesson('first-page');
    data_set($lesson, $path, $value);
    $catalog->shouldReceive('lesson')->with('first-page')->andReturn($lesson);
    expect(fn () => $catalog->validated())->toThrow(RuntimeException::class, 'first-page:');
})->with([
    ['discussion', ''], ['requires', 'unknown'], ['questions.1.id', 'first-page-1'],
    ['questions.0.answer', 'invalid'], ['questions.0.explanation', ''], ['questions.0.lesson', 'broken'],
    ['tasks.challenge.why', ''], ['examples.1.lines', []],
]);

test('course exams require completion in guided mode and never replace lesson mastery', function () {
    $exams = Assessment::where('scope', '!=', 'lesson')->whereRelation('lesson.learningPath', 'slug', 'laravel')->get();
    expect($exams->where('scope', 'module'))->toHaveCount(count(app(CourseCatalog::class)->manifest()['modules']))
        ->and($exams->where('scope', 'level'))->toHaveCount(count(app(CourseCatalog::class)->manifest()['completed_levels']));
    foreach ($exams as $exam) {
        $url = route('activities.show', ['assessment' => $exam->slug]);
        $this->get($url)->assertSee('This lesson has a prerequisite');
    }
    $this->learner->forceFill(['free_study' => true])->save();
    foreach ($exams as $exam) {
        $this->get(route('activities.show', ['assessment' => $exam->slug]))->assertOk()->assertSee('Exam mode');
        $answers = [];
        foreach ($exam->questions as $index => $question) {
            $answers[$index] = isset($question['keys']) ? array_reverse($question['keys']) : $question['answer'];
        }
        $total = count($exam->questions);
        expect($total)->toBeGreaterThanOrEqual($exam->scope === 'level' ? 50 : 30);
        Livewire::test(KnowledgeCheck::class, ['assessment' => $exam])
            ->set('answers', $answers)->call('submit')->assertHasNoErrors()
            ->assertSet('score', $total)->assertSee('Exam passed')->assertSee('Score history');
        expect($exam->lesson->masteredBy($this->learner))->toBeFalse();
        $attempt = $this->learner->attempts()->whereBelongsTo($exam)->sole();
        $this->get(route('attempts.show', ['attempt' => $attempt->id]))->assertOk()
            ->assertSee($exam->questions[0]['explanation']);
    }
    expect($this->learner->rewards()->sum('points'))->toBe($exams->count() * 30)
        ->and(app(Performance::class)->topics($this->learner))->toHaveCount(Lesson::where('course', true)->whereRelation('learningPath', 'slug', 'laravel')->distinct()->count('topic'));
    $this->actingAs(User::factory()->create())->get(route('attempts.show', ['attempt' => $attempt->id]))->assertNotFound();
});

test('multiple selection requires the complete valid set and supports private retry', function () {
    $this->learner->forceFill(['free_study' => true])->save();
    $quiz = Assessment::whereSlug('module-1-exam')->firstOrFail();
    $answers = [];
    foreach ($quiz->questions as $i => $q) {
        $answers[$i] = $q['keys'] ?? $q['answer'];
    }
    $index = array_key_first(array_filter($answers, 'is_array'));
    $keys = $answers[$index];
    $answers[$index] = ['fabricated'];
    $test = Livewire::test(KnowledgeCheck::class, ['assessment' => $quiz])
        ->set('answers', $answers)->call('submit')->assertHasErrors('answers.'.$index);
    $answers[$index] = [$keys[0]];
    $test->set('answers', $answers)->call('submit')->assertHasNoErrors()->assertSet('score', 29);
    $attempt = $this->learner->attempts()->sole();
    $this->get(route('review'))->assertOk()->assertSee('Select all that apply');
    $this->post(route('review.retry', ['attempt' => $attempt->id, 'index' => $index]), ['answer' => array_reverse($keys)])
        ->assertRedirect();
    expect($this->learner->attempts()->latest('id')->first()->score)->toBe(1)
        ->and($this->learner->rewards()->sum('points'))->toBe(20);
});

test('the seven Laravel levels include the workshop with personal reference bookmarks', function () {
    $catalog = app(CourseCatalog::class);
    $manifest = $catalog->manifest();
    expect($manifest['modules'])->toHaveCount(17)
        ->and($manifest['completed_levels'])->toHaveCount(7)
        ->and(array_unique(array_column($manifest['projects'], 'title')))->toHaveCount(15)
        ->and(array_unique(array_column($catalog->debugging(), 'title')))->toHaveCount(21);
    $this->get(route('laravel.toolkit'))->assertOk()->assertSee('Release rehearsal and incident review');
    $this->get(route('laravel.toolkit', ['section' => 'debugging']))
        ->assertOk()->assertSee('A Blade zero becomes a dash')->assertSee('<label for="mail">Contact</label>');
    $filters = ['section' => 'reference', 'q' => 'release-decision'];
    $lesson = Lesson::whereSlug('release-decision')->firstOrFail();
    $this->get(route('laravel.toolkit', $filters))->assertOk()->assertSee($lesson->title)->assertDontSee($this->first->title);
    $saved = route('laravel.toolkit', $filters + ['saved' => 1]);
    $this->get($saved)->assertSee('No matches');
    $this->put(route('bookmarks.save', ['kind' => 'lesson', 'id' => $lesson->id]), ['saved' => 1])->assertRedirect();
    $this->get($saved)->assertSee($lesson->title)->assertSee('Remove bookmark');
    $this->get(route('laravel.toolkit', ['section' => 'other']))->assertSessionHasErrors('section');
});

test('the receiving practical stays private through an incomplete submission and resets after a retry', function () {
    $this->learner->free_study = true;
    $this->learner->save();
    $exam = Assessment::whereSlug('level-6-exam')->firstOrFail();
    Livewire::test(KnowledgeCheck::class, ['assessment' => $exam])
        ->assertSee('Practical exam')->assertDontSee('Practical reference solution')
        ->call('submit')->assertHasErrors()->assertDontSee('Practical reference solution')
        ->set('answers', array_column($exam->questions, 'answer'))->call('submit')
        ->assertHasNoErrors()->assertSet('score', 50)->assertSee('Practical reference solution')
        ->call('retry')->assertDontSee('Practical reference solution');
    Livewire::test(KnowledgeCheck::class, ['assessment' => $exam])->call('switchMode')->assertForbidden();
});

test('project entries cannot omit functional requirements', function () {
    $catalog = Mockery::mock(CourseCatalog::class, ['laravel'])->makePartial();
    $catalog->shouldReceive('manifest')->andReturn(array_replace(app(CourseCatalog::class)->manifest(), [
        'projects' => [['title' => 'Test', 'overview' => 'Case', 'scenario' => 'School', 'objectives' => ['Plan']]],
    ]));
    expect(fn () => $catalog->validated())->toThrow(RuntimeException::class, 'missing requirements');
});

test('ungraded practice offers immediate feedback without recording marks or rewards', function () {
    $quiz = $this->first->assessment;
    Livewire::test(KnowledgeCheck::class, ['assessment' => $quiz])
        ->call('switchMode')->assertSet('practice', true)
        ->call('checkOne', 0)->assertHasErrors('answers.0')
        ->set('answers.0', $quiz->questions[0]['answer'])->call('checkOne', 0)
        ->assertSee($quiz->questions[0]['explanation'])->assertSet('checked.0', true)
        ->call('submit')->assertSet('score', null)
        ->call('switchMode')->assertSet('checked', [])->assertSet('answers', [])->assertSet('practice', false);
    expect($this->learner->attempts()->count())->toBe(0)->and($this->learner->rewards()->count())->toBe(0);
});
