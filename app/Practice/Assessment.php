<?php

namespace App\Practice;

use App\Models\PracticeRun;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class Assessment
{
    public function __construct(private Catalog $catalog) {}

    /**
     * @param  array<int,string>  $answers
     * @return array{score:int,checks:list<array<string,mixed>>,level:string}
     */
    public function grade(PracticeRun $run, array $answers, UploadedFile $table): array
    {
        $brief = $this->catalog->brief($run);
        $checks = [];
        $questions = $brief['tasks'];
        foreach ($questions as $i => $task) {
            $expected = $brief['answers'][$i];
            $value = trim($answers[$i] ?? '');
            $correct = is_string($expected) ? $value === $expected : $this->close($value, $expected);
            $checks[] = ['label' => $task['question'], 'correct' => $correct, 'points' => 60 / count($questions),
                'advice' => $correct ? $task['why'] : $task['pitfall'].' '.$task['alternative']];
        }
        $zip = new ZipArchive;
        abort_unless($zip->open($this->catalog->directory($run).'/reference.zip') === true, 500);
        $expected = $this->rows($zip->getFromName('cleaned_dataset.csv'));
        $zip->close();
        $input = $table->get();
        if (strtolower($table->getClientOriginalExtension()) === 'xlsx') {
            $invalid = static fn () => ValidationException::withMessages(['table' => 'Use one small worksheet containing values only. Remove formulas, links and additional sheets or export UTF-8 CSV.']);
            if ($input === false || ! is_file(config('practice.python'))) {
                throw $invalid();
            }
            try {
                $result = Process::timeout(15)->input($input)->run([config('practice.python'), '-I', '-B', '-X', 'utf8', resource_path('practice/workbook.py')]);
            } catch (\Exception) {
                throw $invalid();
            }
            if (! $result->successful()) {
                throw $invalid();
            }
            $input = $result->output();
        }
        $actual = $this->rows($input);
        $columns = array_shift($expected);
        $header = array_shift($actual);
        $missing = array_diff($columns, $header);
        $extra = ($brief['strict'] ?? false) ? array_diff($header, $columns) : [];
        $checks[] = ['label' => 'Required columns', 'correct' => ! $missing && ! $extra, 'points' => 10,
            'advice' => $missing ? 'Missing fields include '.implode(', ', $missing) : ($extra ? 'Remove all unapproved columns before release.' : 'All contracted headers are present.')];
        $key = $brief['key'];
        $target = $brief['target'];
        $mapped = [];
        foreach ($actual as $row) {
            $record = array_combine($header, $row);
            if (isset($record[$key])) {
                $mapped[$record[$key]] = $record;
            }
        }
        $keys = count($mapped) === count($actual) && count($mapped) === count($expected);
        $ordered = ($brief['ordered'] ?? false);
        $sequence = ! $ordered || array_column($expected, array_search($key, $columns, true)) === array_keys($mapped);
        $original = $calculated = 0;
        $discrepancies = [];
        foreach ($expected as $row) {
            $reference = array_combine($columns, $row);
            $record = $mapped[$reference[$key]] ?? [];
            if (! $record) {
                $keys = false;
            }
            $matches = true;
            foreach ($reference as $name => $value) {
                $input = $record[$name] ?? null;
                $ok = $input !== null && ($input === $value || ($name !== $key && ! preg_match('/^0\d/', $value) && is_numeric($value) && $this->close($input, (float) $value)));
                if (! $ok && count($discrepancies) < 5) {
                    $discrepancies[] = $key.' '.$reference[$key].' · '.$name.' expected '.($value === '' ? 'a blank' : $value);
                }
                if ($name === $target) {
                    $calculated += (int) $ok;
                } elseif (! $ok) {
                    $matches = false;
                }
            }
            $original += (int) $matches;
        }
        $n = count($expected);
        $checks[] = ['label' => 'Event coverage and uniqueness', 'points' => 10, 'correct' => $keys, 'advice' => 'Preserve the exact '.$key.' strings. Include every required key once.'];
        $checks[] = ['label' => 'Other required values', 'points' => 10, 'correct' => $keys && $original === $n, 'advice' => "$original of $n records matched by key outside $target. Check signs, categories and dates."];
        $checks[] = ['label' => $ordered ? 'Sort order and '.$target : 'Verify '.$target, 'points' => 10, 'correct' => $sequence && $keys && $calculated === $n, 'advice' => ! $sequence ? 'Check the requested sort direction and tie breaker.' : "$calculated of $n $target values matched. Numeric tolerance is 0.005."];
        $score = (int) round(collect($checks)->where('correct', true)->sum('points'));
        $uncapped = $score;
        if ($extra || $missing || ! $keys || ! $sequence || $original !== $n || $calculated !== $n) {
            $score = min($score, 79);
        }
        $level = match (true) {
            $score >= 90 => 'Excellent',$score >= 80 => 'Proficient',$score >= 70 => 'Developing',$score >= 60 => 'Needs Improvement',default => 'Requires Review',
        };

        return compact('checks', 'score', 'uncapped', 'level', 'discrepancies');
    }

    private function close(string $input, float $expected): bool
    {
        return is_numeric($input) && abs((float) $input - $expected) <= 0.005;
    }

    /** @return list<list<string>> */
    private function rows(string|false $csv): array
    {
        abort_if($csv === false, 422);
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
        $invalid = static fn () => ValidationException::withMessages(['table' => 'Upload a UTF-8 comma-separated table with unique headers, consistent rows and no formulas.']);
        if (! mb_check_encoding($csv, 'UTF-8') || str_contains($csv, "\0")) {
            throw $invalid();
        }
        $file = fopen('php://temp', 'w+');
        abort_if($file === false, 500);
        fwrite($file, $csv);
        rewind($file);
        $rows = [];
        try {
            while (($row = fgetcsv($file, escape: '')) !== false) {
                if ($row === [null]) {
                    continue;
                }
                if (count($row) > 64 || count($rows) > 2000 || ($rows && count($row) !== count($rows[0]))) {
                    throw $invalid();
                }
                foreach ($row as $cell) {
                    if (mb_strlen($cell) > 500 || preg_match('/^\s*[=+@-]/', $cell) && ! is_numeric($cell)) {
                        throw $invalid();
                    }
                }
                $rows[] = array_map('strval', $row);
            }
        } finally {
            fclose($file);
        }
        if (count($rows) < 2 || count($rows[0]) < 2 || in_array('', $rows[0], true) || count(array_unique($rows[0])) !== count($rows[0])) {
            throw $invalid();
        }

        return $rows;
    }
}
