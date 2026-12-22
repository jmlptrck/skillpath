<?php

namespace App\Learning;

use App\Models\Assessment;
use App\Models\Attempt;
use App\Models\Lesson;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class Performance
{
    /** @return Collection<int, array<string, mixed>> */
    public function answers(User $learner): Collection
    {
        $lessons = Lesson::with('assessment')->get()->keyBy('slug');
        $rows = collect();
        foreach ($learner->attempts()->with('assessment.lesson')->latest('id')->get() as $attempt) {
            $activity = $attempt->assessment;
            foreach ($attempt->questions ?? $activity->questions as $index => $question) {
                if (! isset($attempt->answers[$index])) {
                    continue;
                }
                $answer = $attempt->answers[$index];
                $lesson = $lessons->get($question['lesson'] ?? $activity->lesson->slug, $activity->lesson);
                $rows->push([
                    'attempt' => $attempt,
                    'activity' => $activity,
                    'lesson' => $lesson,
                    'topic' => $question['topic'] ?? $lesson->topic ?? $lesson->title,
                    'correct' => Assessment::correct($question, $answer),
                    'question' => $question,
                    'answer' => $answer,
                    'index' => $index,
                ]);
            }
        }

        return $rows;
    }

    /** @return Collection<int|string, array{lesson: mixed, activity: mixed, correct: int, total: int, percent: float|int}> */
    public function topics(User $learner): Collection
    {
        return $this->answers($learner)->groupBy('topic')->map(function ($rows) {
            $correct = $rows->where('correct', true)->count();
            $example = $rows->first();

            return [
                'lesson' => $example['lesson'],
                'activity' => $example['activity'],
                'correct' => $correct,
                'total' => $rows->count(),
                'percent' => $correct * 100 / $rows->count(),
            ];
        })->sortBy('percent');
    }

    /** @return Collection<int, array{label: string, result: string, date: CarbonImmutable|null}> */
    public function recent(User $learner): Collection
    {
        $attempts = $learner->attempts()->with('assessment')->latest('id')->take(5)->get()
            ->map(fn ($attempt) => [
                'label' => ($attempt->retry_of ? 'Retry · ' : '').$attempt->assessment->title,
                'result' => $attempt->score.' / '.$attempt->total,
                'date' => $attempt->created_at,
            ]);
        $rewards = $learner->rewards()->where(function ($query) {
            $query->whereLike('event', 'lesson:%')->orWhereLike('event', 'module:%');
        })->latest('id')->take(5)->get()->map(fn ($reward) => [
            'label' => $reward->label,
            'result' => '+'.$reward->points.' XP',
            'date' => $reward->created_at,
        ]);

        return $attempts->concat($rewards)->sortByDesc('date')->take(5);
    }

    /**
     * @param  Collection<string, int>  $days
     * @return array<string, mixed>
     */
    public function report(User $learner, Collection $days): array
    {
        $quizzes = $learner->attempts()->whereNull('retry_of')->whereRelation('assessment', 'type', 'quiz')
            ->with('assessment')->oldest('id')->get();
        $scores = $quizzes->map(fn (Attempt $attempt) => round(100 * $attempt->score / max(1, $attempt->total), 1));
        $points = $learner->rewards()->get()
            ->groupBy(fn ($reward) => $reward->created_at->toImmutable()->setTimezone(StudyHistory::ZONE)->toDateString())
            ->map(fn ($items) => $items->sum('points'));
        $today = StudyHistory::today();
        $period = function (CarbonImmutable $start, bool $monthly = false) use ($days, $points) {
            $prefix = $start->format($monthly ? 'Y-m' : 'Y-m-d');
            $filter = fn ($value, $date) => str_starts_with($date, $prefix);

            return [
                'label' => $start->format($monthly ? 'M Y' : 'M j'),
                'minutes' => round($days->filter($filter)->sum() / 60, 2),
                'xp' => $points->filter($filter)->sum(),
            ];
        };

        return [
            'average' => $scores->isEmpty() ? null : round($scores->avg(), 1),
            'scores' => $scores,
            'quizzes' => $quizzes,
            'activities' => $learner->attempts()->whereNull('retry_of')->whereColumn('score', 'total')
                ->whereRelation('assessment', 'type', '!=', 'quiz')->distinct()->count('assessment_id'),
            'weekly' => collect(range(6, 0))->map(fn ($offset) => $period($today->subDays($offset))),
            'monthly' => collect(range(5, 0))->map(fn ($offset) => $period($today->startOfMonth()->subMonths($offset), true)),
            'topics' => $this->topics($learner),
        ];
    }
}
