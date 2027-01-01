<?php

namespace App\Learning;

use App\Models\Assessment;

class FinalPapers
{
    public const SUBJECTS = [
        'web' => ['Web Development Fundamentals', 'laravel', [1, 2, 3, 4]],
        'database' => ['PHP and Database Management', 'laravel', [5, 6, 7]],
        'laravel' => ['Laravel Development', 'laravel', [9, 10, 11, 12, 13, 14, 15, 16, 17]],
        'python' => ['Python Fundamentals', 'python', [2, 3, 5, 6]],
        'business' => ['Business Analytics', 'python', [1, 4, 7, 8, 9, 10, 11, 12]],
        'advanced' => ['Advanced Data Analytics', 'python', [13, 14, 15, 16, 17, 18]],
    ];

    /** @return list<array<string,mixed>> */
    public function draw(string $subject): array
    {
        [, $track,$numbers] = self::SUBJECTS[$subject] ?? abort(404);
        $modules = (new CourseCatalog($track))->manifest()['modules'];
        $byLesson = [];
        foreach ($modules as $module) {
            if (in_array($module['number'], $numbers, true)) {
                foreach ($module['lessons'] as $lesson) {
                    $byLesson[$lesson] = $module['slug'];
                }
            }
        }
        $bank = [];
        $quizzes = Assessment::where('scope', 'lesson')->whereHas('lesson', fn ($q) => $q->whereIn('slug', array_keys($byLesson)))->with('lesson:id,slug')->get(['id', 'lesson_id', 'questions']);
        foreach ($quizzes as $quiz) {
            $slug = $quiz->lesson->slug;
            foreach ($quiz->questions as $question) {
                if (($question['format'] ?? null) === 'multi' || (! isset($question['choices']) && ! in_array($question['format'] ?? '', ['text', 'code'], true)) || mb_strlen($question['answer']) > 250) {
                    continue;
                }
                $bank[$question['prompt']] = ['lesson' => $slug, 'module' => $byLesson[$slug]] + $question;
            }
        }
        abort_if(count($bank) < 100, 503, 'This subject requires a fully installed curriculum.');
        $pool = collect($bank)->shuffle();
        $selected = [];
        foreach ($pool->groupBy('module') as $group) {
            foreach (['Easy', 'Moderate', 'Hard'] as $level) {
                if ($row = $group->firstWhere('difficulty', $level)) {
                    $selected[$row['prompt']] = $row;
                }
            }
        }
        foreach ($pool as $row) {
            $selected[$row['prompt']] = $row;
            if (count($selected) === 50) {
                break;
            }
        }
        $paper = array_values($selected);
        shuffle($paper);

        return $paper;
    }
}
