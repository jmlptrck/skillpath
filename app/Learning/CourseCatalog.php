<?php

namespace App\Learning;

use Illuminate\Support\Facades\File;
use RuntimeException;

class CourseCatalog
{
    public function __construct(public readonly string $path = 'laravel')
    {
        $this->check(in_array($path, ['laravel', 'python'], true), $path, 'unknown curriculum');
    }

    /** @return array<string, mixed> */
    public function manifest(): array
    {
        return File::json(resource_path("courses/{$this->path}/course.json"), JSON_THROW_ON_ERROR);
    }

    /** @return list<array<string, string>> */
    public function debugging(): array
    {
        $cases = [];
        if ($this->path === 'laravel') {
            foreach (File::json(resource_path('courses/laravel/debugging.json'), JSON_THROW_ON_ERROR) as $row) {
                if (! is_array($row)) {
                    throw new RuntimeException('Invalid debugging case');
                }
                $case = [];
                foreach ($row as $field => $value) {
                    if (! is_string($field) || ! is_string($value)) {
                        throw new RuntimeException('Invalid debugging detail');
                    }
                    $case[$field] = $value;
                }
                $cases[] = $case;
            }
        }

        return $cases;
    }

    /** @return list<array<string, mixed>> */
    public function projects(): array
    {
        $projects = [];
        foreach ($this->manifest()['projects'] ?? [] as $project) {
            if (! is_array($project) || ! isset($project['title'])) {
                throw new RuntimeException('Invalid project');
            }
            $fields = [];
            foreach ($project as $key => $value) {
                if (! is_string($key)) {
                    throw new RuntimeException('Invalid project field');
                }
                $fields[$key] = $value;
            }
            $projects[] = $fields;
        }

        return $projects;
    }

    public function chartPath(int $number, string $slug): ?string
    {
        $module = $this->manifest()['modules'][$number - 1] ?? [];
        if ($this->path !== 'python' || ! in_array($slug, $module['lessons'] ?? [], true)
            || ! ($module['charts'] ?? false) && ! in_array($slug, $module['figures'] ?? [], true)) {
            return null;
        }
        $chart = $this->lesson($slug)['chart'] ?? [];
        $extension = match ($chart['type'] ?? null) {
            'plotly' => 'html',
            'static' => 'png',
            default => null,
        };

        return $extension ? resource_path("courses/python/materials/$slug.$extension") : null;
    }

    /** @return array<string, string> */
    public function downloads(int $number): array
    {
        $module = $this->manifest()['modules'][$number - 1] ?? [];
        if ($this->path !== 'python' || ! $module) {
            return [];
        }
        $files = ["module-$number.zip"];
        foreach ($module['related'] ?? [] as $name) {
            $this->check((bool) preg_match('/^[a-z0-9-]+$/D', $name), $name, 'invalid related table');
            $files[] = "$name.csv";
        }
        if ($module['dataframes'] ?? false) {
            foreach ($module['lessons'] as $slug) {
                $this->check((bool) preg_match('/^py-[a-z0-9-]+$/D', $slug), $slug, 'invalid frame name');
                $files[] = "$slug.csv";
            }
        }
        foreach ($module['materials'] as $name) {
            $this->check((bool) preg_match('/^[a-z0-9-]+$/D', $name), $name, 'invalid case name');
            array_push($files, "$name.csv", "$name-prepared.csv", "$name.ipynb", "$name-portable.ipynb");
        }

        return collect($files)->mapWithKeys(fn (string $file) => [$file => resource_path("courses/python/materials/$file")])->all();
    }

    /** @return list<array<string, mixed>> */
    public function cases(int $number): array
    {
        $this->downloads($number);

        $cases = [];
        foreach ($this->manifest()['modules'][$number - 1]['materials'] as $name) {
            $cases[] = File::json(resource_path("courses/python/materials/$name.json"), JSON_THROW_ON_ERROR);
        }

        return $cases;
    }

    /** @return array<string, mixed> */
    public function lesson(string $slug): array
    {
        if (! preg_match('/^[a-z0-9-]+$/D', $slug)) {
            throw new RuntimeException('Invalid lesson slug');
        }

        return File::json(resource_path("courses/{$this->path}/lessons/{$slug}.json"), JSON_THROW_ON_ERROR);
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
        $functions = $this->path === 'python' ? File::json(resource_path('courses/python/functions.json'), JSON_THROW_ON_ERROR) : [];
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
            if ($this->path === 'python') {
                $this->check(str_starts_with($name, 'py-') && ($module['number'] !== 8 || count($module['lessons']) >= 25), $name, 'invalid Python module');
                $this->check(count(array_unique($module['materials'] ?? [])) >= 2, $name, 'missing cases');
                foreach ($this->downloads($module['number']) as $file) {
                    $this->check(is_file($file) && filesize($file) > 0, $name, 'missing '.$file);
                }
                foreach ($this->cases($module['number']) as $indexInModule => $case) {
                    $this->check($case['name'] === $module['materials'][$indexInModule] && count($case['frames']) === 2 && filled($case['output']), $name, 'incomplete comparison');
                    $this->validateFrames($name, $case['frames'], ['Raw', 'Prepared']);
                    $related = array_keys($case['related'] ?? []);
                    $this->check(! array_diff($module['related'] ?? [], $related)
                        && ! array_diff($related, $module['related'] ?? [], $module['materials']), $name, 'missing related table');
                }
            }
            foreach ($module['lessons'] as $slug) {
                $unit = $this->lesson($slug);
                $this->check(! isset($lessons[$slug]) && $unit['slug'] === $slug, $slug, 'duplicate or wrong slug');
                $this->check(array_key_exists('requires', $unit) && $unit['requires'] === $previous, $slug, 'invalid prerequisite');
                foreach (['title', 'topic', 'goal', 'intro', 'terms', 'discussion', 'analogy', 'summary', 'tip', 'syntax'] as $field) {
                    $this->check(filled($unit[$field] ?? null), $slug, 'missing '.$field);
                }
                $this->check(($unit['minutes'] ?? 0) > 0 && count($unit['examples'] ?? []) >= 2, $slug, 'missing examples or duration');
                if ($this->path === 'laravel') {
                    $steps = $unit['flow'] ?? [];
                    $this->check(is_array($steps) && array_is_list($steps) && count($steps) >= 3
                        && count(array_filter($steps, fn ($step) => is_string($step) && filled($step))) === count($steps),
                        $slug, 'invalid lesson diagram');
                }
                foreach ($unit['examples'] as $example) {
                    $this->check(filled($example['code']) && filled($example['output'])
                        && count(explode("\n", $example['code'])) === count($example['lines'])
                        && ! in_array('', $example['lines'], true), $slug, 'missing code commentary');
                }
                $tasks = ['guided', 'first', 'second', 'debug', 'challenge'];
                if ($this->path === 'python') {
                    $this->check(str_starts_with($slug, 'py-') && $unit['language'] === 'python' && filled($unit['decision'] ?? null), $slug, 'missing business context');
                    $this->check(filled($unit['functions'] ?? null) && ! array_diff($unit['functions'], array_keys($functions)), $slug, 'unknown Python reference');
                    $this->check($module['number'] !== 4 || filled($unit['manual'] ?? null), $slug, 'missing manual calculation');
                    if (($module['charts'] ?? false) || in_array($slug, $module['figures'] ?? [], true)) {
                        $chart = $unit['chart'] ?? [];
                        $chartFile = $this->chartPath($module['number'], $slug);
                        $this->check($chartFile && is_file($chartFile) && filled($chart['caption'] ?? null)
                            && filled($chart['code'] ?? null) && count(explode("\n", $chart['code'])) === count($chart['lines'] ?? []), $slug, 'missing rendered chart or explanation');
                    }
                    if ($module['dataframes'] ?? false) {
                        $this->check($unit['dataframe'] ?? false, $slug, 'missing dataframes');
                        $this->validateFrames($slug, $unit['frames'] ?? [], ['Before', 'After']);
                    }
                    $tasks[] = 'third';
                    $tasks[] = 'business';
                }
                foreach ($tasks as $task) {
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
            if ($this->path === 'python' && $exam['scope'] === 'lab') {
                $key = 'lab:'.$exam['after'];
                $this->check(isset($lessons[$exam['after']]) && ! isset($assessments[$key]) && filled($exam['instructions'])
                    && is_file(resource_path('courses/python/materials/'.$this->labFile($slug)))
                    && count($exam['questions']) === 10 && filled($exam['questions'][0]['reference']), $slug, 'invalid laboratory');
                $assessments[$key] = true;
                foreach ($exam['questions'] as $question) {
                    $this->validateQuestion($question['lesson'], $question, $questions, $prompts);
                    $this->check(($lessons[$question['lesson']]['topic'] ?? null) === $question['topic']
                        && ($question['lesson'] === $exam['after'] || ($module && in_array($question['lesson'], $levels[$module['level']], true))), $slug, 'invalid lab topic');
                }

                continue;
            }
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

        foreach ($this->manifest()['completed_levels'] ?? [] as $level) {
            $this->check(isset($levels[$level]) && isset($assessments['level:'.last($levels[$level])]), $level, 'missing level exam');
        }

        foreach ($this->projects() as $project) {
            foreach (['title', 'overview', 'scenario', 'objectives', 'requirements', 'technologies', 'database', 'diagram',
                'pages', 'interface', 'milestones', 'behavior', 'tests', 'rubric', 'extensions', 'implementation'] as $field) {
                $this->check(filled($project[$field] ?? null), $project['title'] ?? 'project', 'missing '.$field);
            }
            foreach ($project['implementation'] as $slug) {
                $this->check(isset($lessons[$slug]), $project['title'], 'unknown implementation lesson');
            }
        }

        foreach ($this->debugging() as $case) {
            foreach (['title', 'lesson', 'broken', 'symptom', 'expected', 'hint', 'cause', 'fix', 'prevention'] as $field) {
                $this->check(filled($case[$field] ?? null), 'debugging', 'missing '.$field);
            }
            $this->check(isset($lessons[$case['lesson']]) && $case['broken'] !== $case['fix'], $case['title'], 'invalid debugging case');
        }

        return $lessons;
    }

    /**
     * @param  list<array<string, mixed>>  $frames
     * @param  list<string>  $labels
     */
    private function validateFrames(string $slug, array $frames, array $labels): void
    {
        $this->check(array_column($frames, 'label') === $labels && count($frames) === 2, $slug, 'invalid comparison');
        foreach ($frames as $frame) {
            $width = count($frame['columns']);
            $this->check($width > 0 && $width === count($frame['types']) && count($frame['rows']) === min(15, $frame['count']), $slug, 'invalid preview');
            foreach ($frame['rows'] as $row) {
                $this->check(isset($row['index']) && is_bool($row['duplicate']) && count($row['cells']) === $width
                    && ! array_diff($row['changed'], array_keys($row['cells'])), $slug, 'incorrect preview row');
            }
        }
    }

    public function labFile(string $slug): string
    {
        if ($this->path !== 'python' || ! in_array($slug, $this->manifest()['exams'], true)
            || preg_match('/^py-([a-z0-9-]+)-lab$/D', $slug, $match) !== 1) {
            throw new RuntimeException("Unknown laboratory file for $slug");
        }

        return $match[1].'.csv';
    }

    /** @return list<array<string,mixed>> */
    public function exams(): array
    {
        $exams = [];
        foreach ($this->manifest()['exams'] ?? [] as $slug) {
            $this->check((bool) preg_match('/^[a-z0-9-]+$/D', $slug), $slug, 'invalid exam slug');
            $this->check($this->path !== 'python' || str_starts_with($slug, 'py-'), $slug, 'missing exam prefix');
            $exam = File::json(resource_path("courses/{$this->path}/exams/{$slug}.json"), JSON_THROW_ON_ERROR);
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
