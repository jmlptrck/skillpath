<?php

namespace App\Coding;

use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

class Results
{
    /** @return list<array{label:string,ok:bool,detail:string}> */
    public function inspect(string $output, string $version): array
    {
        $doc = json_decode($output, true, 12);
        if (($doc['version'] ?? null) !== $version) {
            throw ValidationException::withMessages(['output' => 'Choose result.json exported from this dataset version.']);
        }
        $case = explode('-', $version)[0];
        $controls = $case === 'digos' ? null : (File::json(resource_path('coding/cases.json'))[$case]['controls'] ?? null);
        foreach (['raw', 'clean', 'review', 'totals'] as $key) {
            $rows = $doc[$key] ?? null;
            if (! is_array($rows) || ! array_is_list($rows) || count($rows) > 100) {
                throw ValidationException::withMessages(['output' => "Expected a list of up to 100 records in $key."]);
            }
            foreach ($rows as $row) {
                if (! is_array($row) || count($row) > 30 || (! $controls && ! array_key_exists($key === 'totals' ? 'branch' : 'transaction_id', $row)) || ! array_all($row, fn ($v) => is_scalar($v) || $v === null)) {
                    throw ValidationException::withMessages(['output' => "Invalid $key record. Re-export using the supplied cell."]);
                }
            }
        }

        return $controls ? (new CaseChecks)->evaluate($case, $doc, $controls) : $this->digos($doc);
    }

    /** @param array<string,mixed> $doc
     * @return list<array{label:string,ok:bool,detail:string}> */
    private function digos(array $doc): array
    {
        $checks = [];
        $add = static function (string $label, bool $ok, string $detail) use (&$checks) {
            $checks[] = compact('label', 'ok', 'detail');
        };
        $count = count($doc['raw']);
        $events = static function (array $rows): array {
            $facts = [];
            foreach ($rows as $row) {
                $facts[] = json_encode([$row['transaction_id'], $row['branch'] ?? null, $row['quantity'] ?? null, $row['unit_price'] ?? null]);
            }
            sort($facts);

            return $facts;
        };
        $raw = [];
        $file = file(resource_path('coding/digos.csv'), FILE_IGNORE_NEW_LINES);
        if (! $file) {
            throw new \RuntimeException('Missing Digos ledger.');
        }
        $headers = str_getcsv(array_shift($file), escape: '');
        foreach ($file as $line) {
            [$id,$branch,$qty,$price] = str_getcsv($line, escape: '');
            $raw[] = array_combine($headers, [$id, $branch, (int) $qty, $price === '' ? null : (float) $price]);
        }
        $add('Source preserved', $events($raw) === $events($doc['raw']), "Received $count source rows. Keep the original values and labels in raw. Work on a copy.");
        $clean = $doc['clean'];
        $ids = array_column($clean, 'transaction_id');
        $add('One copy per event', count(array_keys($ids, 'T02', true)) === 1 && count(array_unique($ids)) === count($ids), 'Check repeated IDs against every column. Keep one copy of the identical transmission.');
        $return = array_find($clean, static fn ($row) => $row['transaction_id'] === 'T04');
        $signed = $this->same($return['quantity'] ?? null, -1);
        $add('Signed returns', $signed, 'T04 is missing or has a changed sign. Negative quantity is a legitimate return. Inspect filters such as quantity > 0.');
        $r = $doc['review'][0] ?? [];
        $add('Unpriced review', count($doc['review']) === 1 && ($r['transaction_id'] ?? null) === 'T05' && ($r['branch'] ?? null) === 'Davao' && $this->same($r['quantity'] ?? null, 2)
            && array_key_exists('unit_price', $r) && $r['unit_price'] === null && (bool) preg_match('/price|pricing|unpriced|cost|presyo/i', (string) ($r['reason'] ?? '')),
            'Set aside T05 alone with its original fields and a reason such as missing price. Leave the unknown price blank.');
        $expected = ['T01' => ['Digos', 2, 125], 'T02' => ['Digos', 1, 100], 'T03' => ['Davao', 3, 80], 'T04' => ['Digos', -1, 125], 'T06' => ['Davao', 1, 60]];
        $bad = array_diff(array_keys($expected), $ids);
        $sum = 0;
        foreach ($clean as $row) {
            $key = (string) $row['transaction_id'];
            [$branch,$qty,$price] = $expected[$key] ?? [null, 0, 0];
            if (! $branch || ($row['branch'] ?? null) !== $branch || ! $this->same($row['quantity'] ?? null, $qty) || ! $this->same($row['unit_price'] ?? null, $price) || ! $this->same($row['net_sales'] ?? null, $qty * $price)) {
                $bad[] = $key;
            }
            if (is_numeric($row['net_sales'] ?? null)) {
                $sum += (float) $row['net_sales'];
            }
        }
        $add('Clean ledger', ! $bad && count($clean) === 5, 'Check '.implode(', ', array_slice($bad, 0, 5)).'. Normalize each branch. Multiply the signed quantity by the verified price for each ID.');
        $totals = array_column($doc['totals'], 'net_sales', 'branch');
        $branches = count($doc['totals']) === 2 && $this->same($totals['Digos'] ?? null, 225) && $this->same($totals['Davao'] ?? null, 300);
        $add('Branch net sales', $branches, 'The summary does not match both stores. Group clean by the normalized branch and sum signed sales.');
        $add('Reconciliation', $branches && $this->same($sum, 525), 'The event and branch totals must reconcile. Check for duplicated sales, excluded returns and unpriced events.');

        return $checks;
    }

    private function same(mixed $value, float $expected): bool
    {
        return is_numeric($value) && abs((float) $value - $expected) < 0.005;
    }
}
