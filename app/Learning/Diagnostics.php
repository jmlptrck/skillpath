<?php

namespace App\Learning;

use App\Models\Assessment;
use App\Models\DiagnosticAttempt;
use App\Models\Lesson;
use Illuminate\Support\Facades\File;

class Diagnostics
{
    public const TRACKS = ['laravel' => 'Laravel Web Development', 'python' => 'Python for Business Analytics'];

    public static function level(int $score): string
    {
        return match (true) {
            $score < 40 => 'Foundation Level',
            $score < 60 => 'Beginner Level',
            $score < 75 => 'Intermediate Knowledge',
            $score < 90 => 'Advanced Knowledge',
            default => 'High Knowledge Proficiency',
        };
    }

    /** @return list<array<string,mixed>> */
    public function draw(string $track): array
    {
        abort_unless(isset(self::TRACKS[$track]), 404);
        $questions = File::json(resource_path("diagnostics/$track.json"), JSON_THROW_ON_ERROR);
        $lessons = Lesson::whereRelation('learningPath', 'slug', $track)->where('course', true)->with('module')->whereIn('slug', array_column($questions, 'lesson'))->get()->keyBy('slug');
        $paper = [];
        foreach ($questions as $i => $row) {
            $lesson = $lessons->get($row['lesson']);
            abort_unless($lesson?->module !== null, 503, 'Install the numbered curriculum to start this diagnostic.');
            shuffle($row['choices']);
            $paper[] = $row + ['id' => $track.'-placement-'.($i + 1), 'module' => $lesson->module->number, 'title' => $lesson->title, 'unit' => $lesson->module->title];
        }

        return $paper;
    }

    /** @return array<string,mixed> */
    public function report(DiagnosticAttempt $exam): array
    {
        $topics = [];
        $misses = [];
        $answers = $exam->answers;
        foreach ($exam->paper as $i => $q) {
            $topic = $q['topic'];
            $topics[$topic] ??= ['total' => 0, 'correct' => 0];
            $topics[$topic]['total']++;
            if (isset($answers[$i]) && Assessment::correct($q, $answers[$i])) {
                $topics[$topic]['correct']++;
            } else {
                $misses[$q['lesson']] = $q;
            }
        }
        foreach ($topics as $name => $counts) {
            $topics[$name]['percent'] = (int) round($counts['correct'] * 100 / $counts['total']);
        }
        $topics = collect($topics)->sortBy('percent')->all();
        $revision = collect($misses)->sortBy(fn ($q) => [$q['module'], $topics[$q['topic']]['percent']])->values()->all();
        $start = $revision[0] ?? null;
        $next = Lesson::whereRelation('learningPath', 'slug', $exam->subject)->where('course', true)
            ->whereDoesntHave('progress', fn ($q) => $q->where('user_id', $exam->user_id)->whereNotNull('completed_at'))
            ->orderBy('position')->first(['slug', 'title']);
        $level = self::level((int) $exam->score);

        return compact('topics', 'revision', 'start', 'next', 'level');
    }
}
