<?php

namespace App\Practice;

use App\Learning\StudyHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class Progress
{
    public function __construct(private Catalog $catalog, private StudyHistory $history) {}

    /** @return array<string,mixed> */
    public function report(User $user): array
    {
        $catalog = $this->catalog->all();
        $graded = $user->practiceRuns()->whereNotNull('score')->orderByDesc('submitted_at')->latest('id')
            ->get(['id', 'activity', 'topic', 'title', 'difficulty', 'score', 'submitted_at']);
        $complete = $graded->filter(fn ($r) => $r->passed())->unique('activity')->whereIn('activity', array_keys($catalog));
        $remaining = array_diff_key($catalog, array_flip($complete->pluck('activity')->all()));
        $incomplete = $user->practiceRuns()->whereNull('submitted_at')->latest('updated_at')->limit(5)->get();
        $active = DB::table('practice_days')->where('user_id', $user->id)->orderBy('day')->pluck('seconds', 'day');
        $days = $active->all();
        $month = [];
        foreach ($graded as $run) {
            $date = $run->submitted_at?->setTimezone(StudyHistory::ZONE);
            if (! $date) {
                continue;
            }
            $days[$date->toDateString()] ??= 0;
            $month[$date->format('Y-m')][] = $run->score;
        }
        ksort($days);
        $study = $this->history->summary(collect($days));
        $series = collect(array_reverse(array_slice($month, 0, 12, true), true))->map(fn ($rows, $label) => ['label' => $label, 'score' => round(array_sum($rows) / count($rows), 1)])->values();
        $topics = $graded->groupBy('topic')->map(fn ($rows) => round($rows->avg('score'), 1))->sort();
        $difficulty = $graded->groupBy('difficulty')->map(fn ($rows) => round($rows->avg('score'), 1));
        $weak = $topics->filter(fn ($value) => $value < 80)->keys();
        $recommended = collect($remaining)->sortBy(fn ($item) => $weak->contains($item['topic']) ? 0 : 1)->keys()->first()
            ?? $graded->sortBy('score')->pluck('activity')->first() ?? array_key_first($catalog);
        $charts = [
            'Active minutes · last seven days' => collect(range(6, 0))->map(function ($i) use ($days) {
                $date = StudyHistory::today()->subDays($i);

                return ['label' => $date->format('D'), 'minutes' => round(($days[$date->toDateString()] ?? 0) / 60, 1)];
            }),
            'Monthly average' => $series,
            'Latest 12 submissions' => $graded->take(12)->reverse()->map(fn ($r) => ['label' => '#'.$r->id, 'score' => $r->score])->values(),
            'Topic mastery' => $topics->map(fn ($score, $topic) => ['label' => $topic, 'score' => $score])->values(),
            'Catalog completion' => collect([['label' => 'Passed', 'score' => round(100 * $complete->count() / max(1, count($catalog)), 1)]]),
        ];

        return compact('catalog', 'graded', 'complete', 'remaining', 'incomplete', 'study', 'topics', 'difficulty', 'recommended', 'charts');
    }
}
