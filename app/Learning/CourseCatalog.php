<?php

namespace App\Learning;

use Illuminate\Support\Facades\File;
use RuntimeException;

class CourseCatalog
{
    /** @return array<string, mixed> */
    public function manifest(): array
    {
        return File::json(resource_path('courses/laravel/course.json'), JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> */
    public function lesson(string $slug): array
    {
        if (! preg_match('/^[a-z0-9-]+$/D', $slug)) {
            throw new RuntimeException('Invalid lesson slug');
        }

        return File::json(resource_path("courses/laravel/lessons/{$slug}.json"), JSON_THROW_ON_ERROR);
    }

    /** @return array<string, array<string, mixed>> */
    public function validated(): array
    {
        $lessons = [];
        $questions = [];
        $prompts = [];
        $previous = null;
        $modules = $this->manifest()['modules'] ?? [];
        $this->check(count($modules) > 0, 'course', 'empty manifest');
        $seen = [];
        $endings = [];
        $levels = [];
        $assessments = [];
        foreach ($modules as $index => $module) {
            $name = $module['slug'] ?? '';
            $this->check(filled($name) && ! isset($seen[$name]) && ($module['number'] ?? null) === $index + 1
                && filled($module['level'] ?? null) && filled($module['title'] ?? null)
                && count($module['lessons'] ?? []) >= 10, $name, 'invalid module or fewer than ten lessons');
            $seen[$name] = true;
            $endings[last($module['lessons'])] = $module;
            $levels[$module['level']] = array_merge($levels[$module['level']] ?? [], $module['lessons']);
            foreach ($module['lessons'] as $slug) {
                $unit = $this->lesson($slug);
                $this->check(! isset($lessons[$slug]) && $unit['slug'] === $slug, $slug, 'duplicate or wrong slug');
                $this->check(array_key_exists('requires', $unit) && $unit['requires'] === $previous, $slug, 'invalid prerequisite');
                foreach (['title', 'topic', 'goal', 'intro', 'terms', 'discussion', 'analogy', 'summary', 'tip', 'syntax'] as $field) {
                    $this->check(filled($unit[$field] ?? null), $slug, 'missing '.$field);
                }
                $this->check(($unit['minutes'] ?? 0) > 0 && count($unit['examples'] ?? []) >= 2, $slug, 'missing examples or duration');
                foreach ($unit['examples'] as $example) {
                    $this->check(filled($example['code']) && filled($example['output'])
                        && count(explode("\n", $example['code'])) === count($example['lines'])
                        && ! in_array('', $example['lines'], true), $slug, 'missing code commentary');
                }
                foreach (['guided', 'first', 'second', 'debug', 'challenge'] as $task) {
                    $exercise = $unit['tasks'][$task] ?? [];
                    foreach (['problem', 'expected', 'solution', 'why', 'alternative'] as $field) {
                        $this->check(filled($exercise[$field] ?? null), $slug, $task.' missing '.$field);
                    }
                    $this->check(count($exercise['hints']) === 3 && ! in_array('', $exercise['hints'], true), $slug, 'invalid hints');
                }
                $this->check(count($unit['questions']) >= 10, $slug, 'too few questions');
                foreach ($unit['questions'] as $question) {
                    $this->validateQuestion($slug, $question, $questions, $prompts);
                }
                $lessons[$slug] = $unit;
                $previous = $slug;
            }
        }

        foreach ($this->exams() as $exam) {
            $slug = $exam['slug'];
            $module = $endings[$exam['after']] ?? null;
            $this->check($module !== null && filled($exam['title']) && in_array($exam['scope'], ['level', 'module'], true), $slug, 'invalid exam reference');
            $level = $exam['scope'] === 'level';
            $key = $exam['scope'].':'.$exam['after'];
            $this->check(! isset($assessments[$key]), $slug, 'duplicate exam placement');
            $assessments[$key] = true;
            $required = $level ? $levels[$module['level']] : $module['lessons'];
            $this->check(count($exam['questions']) >= ($level ? 50 : 30) && last($required) === $exam['after'], $slug, 'invalid exam size or placement');
            $sources = array_column($exam['questions'], 'lesson');
            $this->check(! array_diff($required, $sources) && ! array_diff($sources, $required), $slug, 'incorrect exam coverage');
            foreach ($exam['questions'] as $question) {
                $this->validateQuestion($question['lesson'], $question, $questions, $prompts);
                $this->check($question['topic'] === $lessons[$question['lesson']]['topic'], $slug, 'invalid topic');
            }
        }

        foreach (array_keys($endings) as $ending) {
            $this->check(isset($assessments['module:'.$ending]), $ending, 'missing module exam');
        }

        foreach ($this->manifest()['projects'] ?? [] as $project) {
            foreach (['title', 'overview', 'scenario', 'objectives', 'requirements', 'technologies', 'database', 'diagram',
                'pages', 'interface', 'milestones', 'behavior', 'tests', 'rubric', 'extensions', 'implementation'] as $field) {
                $this->check(filled($project[$field] ?? null), $project['title'] ?? 'project', 'missing '.$field);
            }
        }

        return $lessons;
    }

    /** @return list<array<string,mixed>> */
    public function exams(): array
    {
        $exams = [];
        foreach ($this->manifest()['exams'] ?? [] as $slug) {
            $this->check((bool) preg_match('/^[a-z0-9-]+$/D', $slug), $slug, 'invalid exam slug');
            $exam = File::json(resource_path("courses/laravel/exams/{$slug}.json"), JSON_THROW_ON_ERROR);
            $this->check($exam['slug'] === $slug, $slug, 'wrong exam slug');
            $exams[] = $exam;
        }

        return $exams;
    }

    /**
     * @param  array<string, mixed>  $question
     * @param  array<string, bool>  $questions
     * @param  array<string, bool>  $prompts
     */
    private function validateQuestion(string $slug, array $question, array &$questions, array &$prompts): void
    {
        $prompt = str($question['prompt'])->lower()->squish()->toString();
        $id = $question['id'];
        $this->check(filled($id) && ! isset($questions['id:'.$id]) && $prompt !== '' && ! isset($prompts['text:'.$prompt]), $slug, 'duplicate or empty question '.$id);
        $this->check($question['lesson'] === $slug && filled($question['topic']), $slug, 'broken question reference '.$id);
        $this->check(filled($question['answer'] ?? null) && filled($question['explanation'] ?? null)
            && in_array($question['difficulty'], ['Easy', 'Moderate', 'Hard'], true), $slug, 'invalid answer or explanation '.$id);
        if (isset($question['choices'])) {
            $choices = $question['choices'];
            $this->check(count(array_unique($choices)) === count($choices) && count($choices) >= 2
                && filled($question['incorrect']), $slug, 'invalid choices '.$id);
            if (($question['format'] ?? '') === 'multi') {
                $keys = $question['keys'] ?? [];
                $this->check(count($keys) >= 2 && count($keys) < count($choices) && ! array_diff($keys, $choices)
                    && count(array_unique($keys)) === count($keys) && implode(' · ', $keys) === $question['answer'], $slug, 'invalid selection '.$id);
            } else {
                $this->check(in_array($question['answer'], $choices, true), $slug, 'invalid choices '.$id);
            }
        } else {
            $this->check($question['format'] === 'text', $slug, 'missing question type '.$id);
        }
        $questions['id:'.$id] = $prompts['text:'.$prompt] = true;
    }

    private function check(bool $valid, string $slug, string $message): void
    {
        if (! $valid) {
            throw new RuntimeException($slug.': '.$message);
        }
    }
}
