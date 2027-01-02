<?php

use App\Learning\Diagnostics;
use App\Models\User;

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
