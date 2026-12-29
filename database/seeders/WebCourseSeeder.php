<?php

namespace Database\Seeders;

use App\Learning\CourseCatalog;
use App\Models\Assessment;
use App\Models\LearningPath;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WebCourseSeeder extends Seeder
{
    public function run(CourseCatalog $course): void
    {
        $this->publish($course);
        $this->publish(new CourseCatalog('python'));
    }

    private function publish(CourseCatalog $course): void
    {
        $units = $course->validated();
        $path = LearningPath::whereSlug($course->path)->firstOrFail();
        DB::transaction(function () use ($course, $units, $path) {
            $path->update(['summary' => $course->manifest()['summary'] ?? 'Build web pages from scratch, add JavaScript interactions and process form data with PHP.']);
            foreach ($course->manifest()['modules'] as $entry) {
                $module = $path->modules()->updateOrCreate(['slug' => $entry['slug']], [
                    'title' => $entry['title'],
                    'number' => $entry['number'],
                    'level' => $entry['level'],
                ]);
                foreach ($entry['lessons'] as $offset => $slug) {
                    $unit = $units[$slug];
                    $lesson = $path->lessons()->updateOrCreate(['slug' => $slug], [
                        'course' => true,
                        'module_id' => $module->id,
                        'position' => 1000 * $entry['number'] + $offset + 1,
                        'title' => $unit['title'],
                        'topic' => $unit['topic'],
                        'difficulty' => $entry['difficulty'],
                        'keywords' => $unit['terms'],
                        'minutes' => $unit['minutes'],
                        'body' => implode("\n", [$unit['intro'], $unit['discussion'], $unit['syntax'], ...array_column($unit['examples'], 'code')]),
                    ]);
                    Assessment::updateOrCreate(['slug' => $slug.'-check'], [
                        'lesson_id' => $lesson->id,
                        'type' => 'quiz',
                        'title' => $unit['title'].' · Knowledge check',
                        'instructions' => 'Score 80% to master this lesson. Match the requested spelling and capitalization or select an answer. Retake as often as needed.',
                        'questions' => $unit['questions'],
                    ]);
                }
            }
            foreach ($course->exams() as $exam) {
                Assessment::updateOrCreate(['slug' => $exam['slug']], [
                    'lesson_id' => $path->lessons()->where('slug', $exam['after'])->firstOrFail()->id,
                    'scope' => $exam['scope'],
                    'title' => $exam['title'],
                    'type' => 'quiz',
                    'instructions' => $exam['instructions'] ?? 'Exam mode · '.count($exam['questions']).' questions. Score at least 80%. Complete every item before submitting. Explanations appear after grading. Retakes are unlimited.',
                    'questions' => $exam['questions'],
                ]);
            }
        });
    }
}
