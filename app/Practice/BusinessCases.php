<?php

namespace App\Practice;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use ZipArchive;

class BusinessCases
{
    public const WRITING = [
        'problem' => 'Business question and scope',
        'quality' => 'Data quality report, affected rows and cleaning decisions',
        'findings' => 'Analytical findings, method choice and limitations',
        'summary' => 'Executive summary',
        'action' => 'Recommendation, owner and success measure',
    ];

    public const ASSETS = ['table' => 'cleaned.csv', 'code' => 'analysis.ipynb', 'chart' => 'figure.png'];

    /** @return array<string,array<string,string>> */
    public function catalog(): array
    {
        return File::json(resource_path('simulations/catalog.json'), JSON_THROW_ON_ERROR);
    }

    public function directory(string $assignment): string
    {
        abort_unless(isset($this->catalog()[$assignment]), 404);

        return resource_path('simulations/'.$assignment);
    }

    /** @return array<string,mixed> */
    public function answers(string $assignment): array
    {
        return File::json($this->directory($assignment).'/answers.json', JSON_THROW_ON_ERROR);
    }

    /** @return array<string,bool> */
    public function assess(string $assignment, UploadedFile $table, float $first, float $second): array
    {
        $parser = app(Assessment::class);
        $zip = new ZipArchive;
        abort_unless($zip->open($this->directory($assignment).'/assignment.zip') === true, 500);
        $raw = $parser->rows($zip->getFromName('events.csv'));
        $sites = $parser->rows($zip->getFromName('sites.csv'));
        $zip->close();
        $fields = array_diff(array_shift($raw), ['event_id', 'day', 'site_id', 'memo']);
        array_shift($sites);
        $locations = array_column($sites, 1, 0);
        $source = array_column($raw, null, 0);
        $rows = $parser->rows($table->get());
        $header = array_shift($rows);
        $ids = [];
        $valid = $dates = $cities = $measurements = true;
        foreach ($rows as $row) {
            $record = array_combine($header, $row);
            $id = $record['event_id'] ?? '';
            $expected = $source[$id] ?? null;
            if (isset($ids[$id]) || ! $expected) {
                $valid = false;
            }
            $ids[$id] = true;
            $site = strtoupper(trim($expected[2] ?? ''));
            if (! $expected || ($record['day'] ?? null) !== $expected[1]) {
                $dates = false;
            }
            if (! $expected || ($record['site_id'] ?? null) !== $site || ($record['city'] ?? null) !== $locations[$site]) {
                $cities = false;
            }
            foreach ($fields as $index => $field) {
                if (! $expected || ! isset($record[$field]) || ! $this->equivalent($expected[$index], $record[$field])) {
                    $measurements = false;
                    break;
                }
            }
        }
        [$a,$b] = $this->answers($assignment)['halves'];

        return [
            'One row for every distinct source event' => $valid && count($ids) === count($source),
            'Event dates preserved in YYYY-MM-DD format' => $dates,
            'Standard site IDs and correctly joined city names' => $cities,
            'Source measurements and categories preserved by event ID' => $measurements && $valid && count($ids) === count($source),
            'First half priority metric within 0.01' => abs($a - $first) <= 0.010000001,
            'Second half priority metric within 0.01' => abs($b - $second) <= 0.010000001,
        ];
    }

    private function equivalent(string $expected, string $value): bool
    {
        if (is_numeric($expected)) {
            return is_numeric($value) && abs((float) $expected - (float) $value) < 0.000001;
        }

        return mb_strtolower(trim($expected)) === mb_strtolower(trim($value));
    }
}
