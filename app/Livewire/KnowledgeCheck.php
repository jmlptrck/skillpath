<?php

namespace App\Livewire;

use App\Learning\LearningRewards;
use App\Models\Assessment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class KnowledgeCheck extends Component
{
    public Assessment $assessment;

    /** @var array<int, string|list<string>> */
    public array $answers = [];

    #[Locked]
    public ?int $score = null;

    #[Locked]
    public bool $practice = false;

    /** @var array<int, bool> */
    #[Locked]
    public array $checked = [];

    /** @var array<int, int> */
    #[Locked]
    public array $order = [];

    /** @var array<int, list<string>> */
    #[Locked]
    public array $choices = [];

    public function mount(Assessment $assessment): void
    {
        $this->assessment = $assessment;
        $this->prepareQuestions();
    }

    private function prepareQuestions(): void
    {
        $course = $this->assessment->lesson->course;
        $this->order = array_keys($this->assessment->questions);
        if ($course) {
            shuffle($this->order);
        }
        foreach ($this->assessment->questions as $index => $question) {
            $choices = $question['choices'] ?? [];
            if ($course) {
                shuffle($choices);
            }
            $this->choices[$index] = $choices;
            if (($question['format'] ?? '') === 'multi') {
                $this->answers[$index] = [];
            }
        }
    }

    public function switchMode(): void
    {
        abort_unless($this->assessment->lesson->course && $this->assessment->scope !== 'lab'
            && $this->assessment->slug !== 'level-6-exam', 403);
        $this->practice = ! $this->practice;
        $this->retry();
    }

    public function checkOne(int $index): void
    {
        abort_unless($this->practice && ! $this->assessment->requiredLesson(Auth::user()), 403);
        $question = $this->assessment->questions[$index] ?? null;
        abort_if($question === null, 404);
        $this->validate(["answers.$index" => Assessment::answerRules($question)], [
            'answers.*.required' => 'Try an answer first.',
        ]);
        $this->checked[$index] = $this->correct($index);
    }

    public function submit(): void
    {
        if ($this->score !== null || $this->practice) {
            return;
        }

        $questions = $this->assessment->questions;
        abort_if($this->assessment->requiredLesson(Auth::user()) !== null, 403);
        $rules = ['answers' => ['array', 'max:'.count($questions)]];
        foreach ($questions as $index => $question) {
            $rules["answers.$index"] = Assessment::answerRules($question);
        }
        $this->validate($rules, [
            'answers.*.required' => 'Please answer this question.',
            'answers.*.regex' => 'Use a positive amount with up to two decimal places.',
        ]);

        $score = 0;
        foreach ($questions as $index => $question) {
            if ($this->correct($index)) {
                $score++;
            }
        }

        $answers = [];
        foreach ($questions as $index => $question) {
            $answers[$index] = Assessment::canonical($question, $this->answers[$index]);
        }
        DB::transaction(function () use ($questions, $score, $answers) {
            $learner = Auth::user();
            $attempt = $learner->attempts()->create([
                'assessment_id' => $this->assessment->id,
                'answers' => $answers,
                'questions' => $questions,
                'score' => $score,
                'total' => count($questions),
            ]);
            app(LearningRewards::class)->attempt($learner, $attempt);
        });
        $this->score = $score;
    }

    protected function correct(int $index): bool
    {
        $question = $this->assessment->questions[$index];

        return Assessment::correct($question, Assessment::canonical($question, $this->answers[$index]));
    }

    public function retry(): void
    {
        $this->reset('answers', 'score', 'checked');
        $this->prepareQuestions();
        $this->resetValidation();
    }

    public function render(): View
    {
        $history = Auth::user()->attempts()->whereBelongsTo($this->assessment)->whereNull('retry_of')
            ->latest('id')->get(['id', 'score', 'total', 'created_at']);

        return view('livewire.knowledge-check', [
            'latest' => $history->first(),
            'history' => $history,
        ]);
    }
}
