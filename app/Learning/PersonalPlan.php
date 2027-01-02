<?php

namespace App\Learning;

use App\Models\Lesson;
use App\Models\StudyPlan;
use App\Models\User;

class PersonalPlan
{
    public const GOALS = ['laravel' => 'Master Laravel Web Development', 'python' => 'Master Python for Business Analytics', 'both' => 'Study both learning paths', 'exam' => 'Prepare for a practical examination', 'job' => 'Prepare for employment', 'project' => 'Complete a personal project', 'weak' => 'Improve specific programming weaknesses'];

    public const STYLES = ['balanced' => 'Balanced learning', 'reading' => 'More explanations', 'coding' => 'More coding exercises', 'math' => 'More mathematical examples', 'project' => 'More practical projects', 'quiz' => 'More quizzes', 'exam' => 'Examination preparation'];

    public const TIMELINES = ['30' => '30-day intensive', '60' => '60 days', '90' => '90 days', 'half' => '6 months', 'year' => '12 months', 'self' => 'Self-paced', 'custom' => 'Custom date'];

    public const DAYS = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    public function __construct(private StudyNext $adaptive) {}

    /** @param array<string,mixed> $input
     * @return array<string,mixed> */
    public function options(array $input, ?StudyPlan $plan): array
    {
        $today = StudyHistory::today();
        $timeline = $input['timeline'];
        $end = match ($timeline) {
            'custom' => $input['target'],
            'half' => $today->addMonthsNoOverflow(6)->subDay()->toDateString(),
            'year' => $today->addYearNoOverflow()->subDay()->toDateString(),
            'self' => null,
            default => $today->addDays((int) $timeline - 1)->toDateString(),
        };
        if ($plan && $timeline !== 'custom' && $plan->settings['timeline'] === $timeline && ! ($input['restart'] ?? false)) {
            $end = $plan->settings['end'];
        }

        return ['goal' => $input['goal'], 'track' => in_array($input['goal'], ['laravel', 'python', 'both'], true) ? $input['goal'] : $input['track'],
            'minutes' => (int) $input['minutes'], 'style' => $input['style'], 'days' => array_map('intval', $input['days']),
            'timeline' => $timeline, 'end' => $end];
    }

    /** @return array{days:array<string,list<array<string,mixed>>>,remaining:int,scheduled:int,capacity:int,reasons:array<string,mixed>,used:int,end:string} */
    public function project(User $user, StudyPlan $plan): array
    {
        $s = $plan->settings;
        $deferred = $plan->deferred;
        $today = StudyHistory::today();
        $now = $today->toDateString();
        $tracks = $s['track'] === 'both' ? ['laravel', 'python'] : [$s['track']];
        $completed = $user->progress()->whereNotNull('completed_at')->pluck('lesson_id')->flip();
        $credit = [];
        $used = 0;
        $ended = false;
        $last = null;
        foreach ($user->dailySessions()->orderBy('day')->select(['day', 'state', 'blocks'])->cursor() as $session) {
            if ($session->day === $now) {
                $ended = $session->state === 'ended';
            }
            foreach ($session->blocks as $block) {
                if (! isset($block['status'])) {
                    continue;
                }
                $key = $block['key'];
                $credit[$key] = ($credit[$key] ?? 0) + $block['minutes'];
                if ($block['status'] === 'done') {
                    $last = $block['track'];
                    if ($session->day === $now) {
                        $used += $block['minutes'];
                    }
                }
            }
        }

        $queues = $reasons = [];
        $remaining = 0;
        foreach ($tracks as $track) {
            $queue = [];
            $diagnostic = $user->diagnostics()->where('subject', $track)->whereNotNull('submitted_at')->latest('id')->first();
            $weak = $diagnostic ? array_column((new Diagnostics)->report($diagnostic)['revision'], 'lesson') : [];
            $signals = $this->adaptive->plan($user, $track);
            $reviews = [];
            foreach ($signals['skills'] as $signal) {
                if ($signal['weak'] || $signal['due']) {
                    $reviews[$signal['slug']] = $signal['day'];
                }
            }
            foreach ($signals['missed'] as $slug => $miss) {
                $reviews[$slug] = $miss['due'];
            }
            $reasons[$track] = ['level' => $diagnostic ? Diagnostics::level($diagnostic->score) : 'No diagnostic yet', 'review' => count($reviews), 'weak' => count($weak)];
            $lessons = Lesson::whereRelation('learningPath', 'slug', $track)->where('course', true)
                ->with('assessment:id,lesson_id,slug')->orderBy('position')->get(['id', 'title', 'slug', 'minutes', 'position']);
            $add = function (Lesson $lesson, string $kind, string $label, int $minutes, bool $optional = false, string $version = '') use (&$queue, &$remaining, $track, $credit, $deferred) {
                $key = $lesson->slug.'/'.$kind.$version;
                $left = $minutes - ($credit[$key] ?? 0);
                if ($left <= 0) {
                    return;
                }
                $remaining += $left;
                $queue[] = compact('key', 'kind', 'label', 'track', 'optional') + ['lesson' => $lesson->slug, 'title' => $lesson->title,
                    'quiz' => $lesson->assessment?->slug, 'minutes' => $left, 'after' => $deferred[$key] ?? ''];
            };
            foreach ($lessons as $lesson) {
                $due = $reviews[$lesson->slug] ?? null;
                if ($due && $completed->has($lesson->id)) {
                    $add($lesson, 'review', 'Spaced review and correction', 10, true, '/'.$due);
                }
            }
            $first = true;
            foreach ($lessons as $lesson) {
                if ($completed->has($lesson->id)) {
                    continue;
                }
                $extra = in_array($lesson->slug, $weak, true) || isset($reviews[$lesson->slug]);
                $minutes = max(10, $lesson->minutes);
                $read = (int) ceil($minutes * 0.5);
                $add($lesson, 'lesson', 'Concept, discussion and worked example', $read + ($s['style'] === 'reading' || $extra ? 5 : 0));
                $add($lesson, 'code', 'Guided coding and independent exercise', $minutes - $read + ($s['style'] === 'coding' ? 10 : 0));
                if ($s['style'] === 'math' && $track === 'python') {
                    $add($lesson, 'math', 'Recalculate an example by hand', 5, true);
                }
                if ($lesson->assessment) {
                    $quizMinutes = 10 + (in_array($s['style'], ['quiz', 'exam']) || $s['goal'] === 'exam' ? 5 : 0);
                    $add($lesson, 'quiz', 'Knowledge check and error review', $quizMinutes);
                    // Planning credit cannot unlock the next lesson. Keep the actual checkpoint visible.
                    if ($first && ! $user->free_study && ($credit[$lesson->slug.'/quiz'] ?? 0) >= $quizMinutes) {
                        $add($lesson, 'checkpoint', 'Check quiz mastery and finish the lesson before moving on', 5, false, '/'.$now);
                    }
                }
                if ($extra) {
                    $add($lesson, 'review', 'Correct a weak point and explain the fix', $s['goal'] === 'weak' ? 15 : 5, true);
                }
                if ($first || ($lesson->position % 5 === 0)) {
                    $applied = in_array($s['goal'], ['exam', 'project', 'job'], true) || in_array($s['style'], ['project', 'exam'], true);
                    $add($lesson, 'lab', $track === 'python' ? 'Independent dataset practice' : 'Client project milestone', $applied ? 30 : 10, true);
                }
                $first = false;
            }
            if ($queue) {
                $queues[$track] = $queue;
            }
        }
        if ($last && count($tracks) > 1 && $tracks[0] === $last) {
            $tracks = array_reverse($tracks);
        }
        $end = $s['end'] ?? $today->addDays(89)->toDateString();
        $days = [];
        $scheduled = 0;
        $capacity = 0;
        $turn = 0;
        $positions = array_fill_keys($tracks, 0);
        for ($date = $today; $date->toDateString() <= $end; $date = $date->addDay()) {
            $day = $date->toDateString();
            if (! in_array($date->dayOfWeekIso, $s['days'], true) || ($ended && $day === $now)) {
                continue;
            }
            $budget = max(0, $s['minutes'] - ($day === $now ? $used : 0));
            $capacity += $budget;
            while ($budget > 0) {
                $block = null;
                for ($n = 0; $n < count($tracks); $n++) {
                    $track = $tracks[$turn++ % count($tracks)];
                    $candidate = $queues[$track][$positions[$track]] ?? null;
                    if ($candidate && $candidate['after'] <= $day) {
                        $block = $candidate;
                        break;
                    }
                }
                if (! $block) {
                    break;
                }
                $duration = min($budget, $block['minutes']);
                $scheduled += $duration;
                $budget -= $duration;
                $block['minutes'] = $duration;
                $days[$day][] = $block;
                $queues[$track][$positions[$track]]['minutes'] -= $duration;
                if (! $queues[$track][$positions[$track]]['minutes']) {
                    $positions[$track]++;
                }
            }
        }

        return compact('days', 'remaining', 'scheduled', 'capacity', 'reasons', 'used', 'end');
    }

    /** Rebuild unfinished work only. The completed part of the day stays frozen. */
    public function refresh(User $user, StudyPlan $plan): void
    {
        $today = StudyHistory::today()->toDateString();
        $session = $user->dailySessions()->where('day', $today)->where('state', '!=', 'ended')->first();
        if (! $session) {
            return;
        }
        $retained = array_values(array_filter($session->blocks, fn ($block) => isset($block['status'])));
        $session->blocks = array_merge($retained, $this->project($user, $plan)['days'][$today] ?? []);
        $session->revision++;
        $session->save();
    }
}
