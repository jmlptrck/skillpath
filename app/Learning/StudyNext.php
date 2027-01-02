<?php

namespace App\Learning;

use App\Coding\Independence;
use App\Coding\ReviewRubric;
use App\Models\Assessment;
use App\Models\CodingReview;
use App\Models\Lesson;
use App\Models\User;
use App\Practice\Catalog;
use Carbon\CarbonImmutable;

class StudyNext
{
    /** @param list<array<string,mixed>> $latest
     * @return array<string,mixed> */
    public function evidence(array $latest): array
    {
        $latest = array_slice($latest, 0, config('adaptive.scores'));
        $scores = array_column($latest, 'percent');
        $mean = array_sum($scores) / count($scores);
        $limited = count($scores) < config('adaptive.minimum');
        $weak = ! $limited && $mean < config('adaptive.target');
        $streak = 0;
        foreach ($latest as $row) {
            if ($row['percent'] < config('adaptive.target') || ! $row['independent']) {
                break;
            }
            $streak++;
        }
        $intervals = config('adaptive.intervals');
        $delay = $streak ? $intervals[min($streak, count($intervals)) - 1] : 1;
        $zone = config('adaptive.timezone');
        $due = CarbonImmutable::parse($latest[0]['date'])->setTimezone($zone)->startOfDay()->addDays($delay);
        $today = CarbonImmutable::now($zone)->startOfDay();

        return [
            'scores' => $scores, 'mean' => round($mean, 2), 'limited' => $limited, 'weak' => $weak,
            'due' => $due->lte($today), 'day' => $due->toDateString(), 'streak' => $streak,
            'label' => $limited ? 'Limited evidence' : ($weak ? 'Review recommended' : 'At target'),
        ];
    }

    /** @return array<string,mixed> */
    public function plan(User $user, string $track): array
    {
        abort_unless(in_array($track, ['python', 'laravel'], true), 404);
        $bank = Lesson::whereRelation('learningPath', 'slug', $track)->orderByDesc('course')->orderBy('position')
            ->with('assessment:id,lesson_id,slug')->get()->keyBy('slug');
        $done = $user->progress()->whereNotNull('completed_at')->pluck('lesson_id');
        $open = [];
        $first = null;
        $locked = [];
        foreach ($bank as $lesson) {
            $stream = (int) $lesson->course;
            if (! $user->free_study && isset($locked[$stream])) {
                continue;
            }
            $open[$lesson->slug] = $lesson;
            if (! $done->contains($lesson->id)) {
                $first ??= $lesson;
                $locked[$stream] = true;
            }
        }
        $groups = $missed = $todo = [];
        $attempts = $user->attempts()->whereRelation('assessment.lesson.learningPath', 'slug', $track)
            ->with('assessment.lesson')->where('total', '>', 0)->latest('id')->get();
        $resolved = [];
        foreach ($attempts as $attempt) {
            if ($attempt->retry_of) {
                $key = $attempt->retry_of.'-'.$attempt->question_index;
                $resolved[$key] ??= $attempt->score === $attempt->total;

                continue;
            }
            $quiz = $attempt->assessment;
            $slug = $quiz->lesson->slug;
            foreach ($attempt->questions ?? $quiz->questions as $i => $question) {
                $key = $attempt->id.'-'.$i;
                if (! isset($attempt->answers[$i]) || ($resolved[$key] ?? false) || Assessment::correct($question, $attempt->answers[$i])) {
                    continue;
                }
                $review = $question['lesson'] ?? $slug;
                $missed[$review] ??= ['title' => $question['topic'] ?? $quiz->title, 'link' => route('review').'#mistake-'.$key,
                    'due' => $attempt->created_at->timezone(config('adaptive.timezone'))->addDay()->toDateString()];
            }
            $groups['quiz-'.$quiz->id][] = ['title' => $quiz->title, 'slug' => $slug, 'date' => $attempt->created_at,
                'independent' => true, 'percent' => 100 * $attempt->score / $attempt->total, 'link' => route('attempts.show', ['attempt' => $attempt])];
        }
        $timed = [];
        if ($track === 'python') {
            foreach ($user->codingWorkspaces()->whereNull('submitted_at')->where('deadline', '>', now())->get(['context', 'title']) as $exam) {
                [, $ref] = explode('/', $exam->context);
                $timed[$ref] = ['title' => $exam->title, 'why' => 'Timed attempt in progress. Resume before the deadline.',
                    'link' => route('coding.show', ['kind' => 'drill', 'ref' => $ref, 'task' => 'exam'])];
            }
            $reviews = CodingReview::whereRelation('check.workspace', 'user_id', $user->id)
                ->whereNotNull('finalized_at')->with(['check:id,coding_workspace_id,hints,created_at', 'check.workspace:id,context,title'])
                ->latest('coding_check_id')->get(['coding_check_id', 'score']);
            foreach ($reviews as $review) {
                $entry = $review->check;
                $work = $entry->workspace;
                [, $ref, $mode, $version] = explode('/', $work->context);
                if (! isset(ReviewRubric::LESSONS[$ref])) {
                    continue;
                }
                $groups['investigation-'.$version][] = [
                    'title' => 'Investigation · '.$work->title, 'slug' => ReviewRubric::LESSONS[$ref],
                    'date' => $entry->created_at, 'percent' => $review->score,
                    'independent' => Independence::unaided($mode) && ! $entry->hints,
                    'link' => $timed[$ref]['link'] ?? route('coding.evidence', ['check' => $entry]),
                ];
            }
            $catalog = app(Catalog::class);
            $items = $catalog->all();
            $links = [];
            foreach ($user->practiceRuns()->latest('submitted_at')->latest('id')->get() as $run) {
                $link = route('practice.show', ['run' => $run]);
                if (! $run->submitted_at) {
                    $todo[] = ['title' => $run->title, 'link' => $link, 'why' => 'Open Practice Lab work'];

                    continue;
                }
                if ($run->score === null || ! isset($items[$run->activity])) {
                    continue;
                }
                $links[$run->activity] ??= $catalog->brief($run)['lesson'];
                $groups['lab-'.$run->topic][] = ['title' => 'Practice · '.$run->topic, 'slug' => $links[$run->activity],
                    'date' => $run->submitted_at, 'independent' => $run->mode === 'independent', 'percent' => $run->score, 'link' => $link,
                    'alternative' => collect($items)->reject(fn ($item, $id) => $id === $run->activity)->where('topic', $run->topic)->keys()->first()];
            }
        }
        foreach ($user->codingWorkspaces()->where('track', $track)->with(['checks' => fn ($q) => $q->select('id', 'coding_workspace_id', 'generation', 'matched')->with('review')->latest('id')->limit(1)])->latest('updated_at')->get() as $workspace) {
            [$kind,$ref,$task] = explode('/', $workspace->context);
            if ($kind === 'drill' && isset($timed[$ref])) {
                continue;
            }
            $check = $workspace->checks->firstWhere('generation', $workspace->generation);
            if ($check?->review?->score !== null || ($workspace->submitted_at && $check?->matched !== false)) {
                continue;
            }
            if ($kind === 'lesson' && ! isset($open[$ref])) {
                continue;
            }
            $todo[] = ['title' => $workspace->title, 'link' => route('coding.show', compact('kind', 'ref', 'task')),
                'why' => $check?->matched === false ? 'Latest output had failed checks. Excluded from grade averages.' : 'Continue your saved editor draft.'];
        }
        $todo = array_merge(array_values($timed), $todo);
        $skills = [];
        foreach ($groups as $rows) {
            $item = $rows[0];
            $skills[] = $this->evidence($rows) + $item;
        }
        usort($skills, static fn ($a, $b) => [$b['due'], $b['weak'], $a['mean']] <=> [$a['due'], $a['weak'], $b['mean']]);
        $priority = array_merge(array_column(array_filter($skills, fn ($s) => $s['due'] || $s['weak']), 'slug'), array_keys($missed), [$first?->slug], array_column($skills, 'slug'), array_keys($open));
        $pool = [];
        foreach (array_unique($priority) as $slug) {
            if (isset($open[$slug]) && $open[$slug]->assessment) {
                $pool[$slug] = $open[$slug];
            }
        }
        $first ??= reset($pool) ?: null;
        $daily = null;
        foreach ($pool as $candidate) {
            if (! $candidate->course) {
                continue;
            }
            $guide = (new CourseCatalog($track))->lesson($candidate->slug);
            $tasks = array_keys($guide['tasks']);
            $day = CarbonImmutable::now(config('adaptive.timezone'))->dayOfYear;
            $daily = ['title' => $candidate->title, 'link' => route('coding.show', ['kind' => 'lesson', 'ref' => $candidate->slug, 'task' => $tasks[$day % count($tasks)]])];
            break;
        }

        return compact('first', 'skills', 'missed', 'todo', 'pool', 'track', 'daily', 'open');
    }
}
