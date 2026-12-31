<?php

namespace App\Learning;

use App\Models\Attempt;
use App\Models\Lesson;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LearningRewards
{
    public function __construct(private StudyHistory $history) {}

    public function restore(User $learner): void
    {
        DB::transaction(function () use ($learner) {
            foreach ($learner->progress()->with('lesson')->whereNotNull('completed_at')->oldest('completed_at')->get() as $record) {
                $this->lesson($learner, $record->lesson, $record->completed_at);
            }
            foreach ($learner->attempts()->with('assessment')->whereNull('questions')->oldest('id')->get() as $attempt) {
                if ($attempt->total === count($attempt->assessment->questions)) {
                    $attempt->questions = $attempt->assessment->questions;
                    $attempt->saveQuietly();
                    $this->attempt($learner, $attempt);
                }
            }
        });
    }

    private function grant(User $user, string $event, string $label, int $points, DateTimeInterface $date): void
    {
        $reward = $user->rewards()->firstOrNew(['event' => $event]);
        if (! $reward->exists) {
            $reward->setCreatedAt($date);
            $reward->fill(compact('points', 'label'))->save();
        }
    }

    public function lesson(User $user, Lesson $lesson, DateTimeInterface $date): void
    {
        $this->grant($user, 'lesson:'.$lesson->id, $lesson->title, 10, $date);
        if ($module = $lesson->module) {
            $ids = $module->lessons->modelKeys();
            $progress = $user->progress()->whereIn('lesson_id', $ids)->whereNotNull('completed_at')->get();
            if ($progress->count() === count($ids)) {
                $this->grant($user, 'module:'.$module->id, $module->title, 100, $progress->max('completed_at'));
            }
        }
        $this->unlock($user);
    }

    public function attempt(User $user, Attempt $attempt): void
    {
        $activity = $attempt->assessment()->firstOrFail();
        $perfect = $attempt->score === $attempt->total;
        if (! $attempt->retry_of && $attempt->total > 0) {
            $passed = $activity->lesson->course
                ? $attempt->score * 5 >= $attempt->total * 4
                : $attempt->score * 3 >= $attempt->total * 2;
            if ($activity->type === 'quiz' && $passed) {
                $this->grant($user, 'quiz:'.$activity->id, $activity->title, 20, $attempt->created_at);
                if ($perfect) {
                    $this->grant($user, 'perfect:'.$activity->id, 'Perfect score · '.$activity->title, 10, $attempt->created_at);
                }
            } elseif ($perfect && $activity->type !== 'quiz') {
                $points = match ($activity->type) {
                    'practice' => 50,
                    'capstone' => 500,
                    default => 40,
                };
                $this->grant($user, $activity->type.':'.$activity->id, $activity->title, $points, $attempt->created_at);
            }
        }
        $this->unlock($user);
    }

    public function practice(User $user, string $activity, string $title): void
    {
        $this->grant($user, 'practice:lab:'.$activity, 'Practice Lab · '.$title, 50, now());
        $this->unlock($user);
    }

    public function investigation(User $user, string $ref, string $title, DateTimeInterface $submitted): void
    {
        $this->grant($user, 'coding:'.$ref, 'Investigation · '.$title, 20, $submitted);
        $this->unlock($user);
    }

    public function unlock(User $user): void
    {
        foreach ($this->badges($user) as $name => $badge) {
            if (! $badge['earned'] && $badge['value'] >= $badge['target']) {
                $user->achievements()->firstOrCreate(['name' => $name]);
            }
        }
    }

    /** @return Collection<string, array{description: string, value: int, target: int, earned: mixed}> */
    public function badges(User $user): Collection
    {
        $events = $user->rewards()->pluck('event');
        $count = fn (string $kind) => $events->filter(fn ($event) => str_starts_with($event, $kind.':'))->count();
        $pathCount = fn (string $slug) => $user->progress()->whereNotNull('completed_at')
            ->whereHas('lesson.learningPath', fn ($query) => $query->where('slug', $slug))->count();
        $storefront = $user->progress()->whereNotNull('completed_at')
            ->whereHas('lesson', fn ($query) => $query->whereIn('slug', ['first-route', 'product-parameter', 'blade-product']))->count();
        $longest = $this->history->summary($this->history->days($user))['longest'];
        $earned = $user->achievements()->pluck('created_at', 'name');
        $perfect = $count('perfect');
        $dataset = $count('practice');
        $cleaned = $user->attempts()->whereNull('retry_of')->whereRelation('assessment', 'slug', 'clean-orders')
            ->whereColumn('score', 'total')->exists() ? 1 : 0;
        $passed = $user->attempts()->whereNull('retry_of')->whereRelation('assessment', 'type', 'quiz')
            ->where(function ($query) {
                $query->whereRaw('score * 5 >= total * 4')
                    ->orWhere(fn ($legacy) => $legacy->whereRelation('assessment.lesson', 'course', false)->whereRaw('score * 3 >= total * 2'));
            })->count();

        return collect([
            'First Steps' => ['Finish a lesson', $count('lesson'), 1],
            'First Perfect Quiz' => ['Score 100% on a quiz', $perfect, 1],
            'Three-Day Streak' => ['Study on 3 consecutive days', $longest, 3],
            'Seven-Day Streak' => ['Study on 7 consecutive days', $longest, 7],
            'Thirty-Day Streak' => ['Study on 30 consecutive days', $longest, 30],
            'Laravel Beginner' => ['Finish 3 Laravel lessons', $pathCount('laravel'), 3],
            'Python Beginner' => ['Finish 3 Python lessons', $pathCount('python'), 3],
            'Data Cleaning Specialist' => ['Complete Clean a sales export', $cleaned, 1],
            'Quiz Master' => ['Pass 3 full quizzes, including retakes', $passed, 3],
            'Problem Solver' => ['Pass a quiz and complete the cleaning activity', min(1, $passed) + min(1, $cleaned), 2],
            'Dataset Explorer' => ['Complete a practice dataset', $dataset, 1],
            'Business Analyst' => ['Clean the export and complete the sales analysis', min(1, $dataset) + min(1, $cleaned), 2],
            'Full-Stack Developer' => ['Finish the three storefront lessons and storefront capstone', $storefront + min(1, $count('capstone')), 4],
        ])->map(function ($criteria, $name) use ($earned) {
            [$description, $value, $target] = $criteria;

            return [
                'description' => $description,
                'value' => $earned->has($name) ? $target : min($value, $target),
                'target' => $target,
                'earned' => $earned->get($name),
            ];
        });
    }
}
