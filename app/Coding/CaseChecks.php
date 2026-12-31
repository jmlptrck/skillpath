<?php

namespace App\Coding;

class CaseChecks
{
    /** @param array<string,mixed> $submitted
     * @param array<string,mixed> $controls
     * @return list<array{label:string,ok:bool,detail:string}> */
    public function evaluate(string $case, array $submitted, array $controls): array
    {
        $checks = [];
        $add = static function (string $label, bool $ok, string $detail) use (&$checks) {
            $checks[] = compact('label', 'ok', 'detail');
        };
        $raw = $controls['raw'];
        $key = array_key_first($raw[0]);
        $add('Original records', $this->match($raw, $submitted['raw'], $key), 'Source values or IDs changed. Rebuild raw from the downloaded CSV.');
        $clean = $submitted['clean'];
        $summary = $submitted['totals'];
        $expected = $controls['clean'];
        $group = match ($case) {
            'monthly' => 'month','segments' => 'method',default => null,
        };
        if ($case === 'segments') {
            foreach (['kmeans', 'ward', 'dbscan', 'diana'] as $method) {
                $labels = array_column($clean, $method, $key);
                $map = [];
                $ok = true;
                foreach ($expected as &$row) {
                    $value = $labels[$row[$key]] ?? null;
                    if (! is_int($value) && ! (is_string($value) && $value !== '')) {
                        $ok = false;
                    }
                    $label = $row[$method];
                    if ($method === 'dbscan' && (($label === -1) !== ((string) $value === '-1'))) {
                        $ok = false;
                    }
                    $map[$label] ??= $value;
                    if ($map[$label] !== $value) {
                        $ok = false;
                    }
                    unset($row[$method]);
                }
                unset($row);
                $add($method.' membership', $ok && count(array_unique($map)) === count($map), 'Check orders only, the specified parameters and group membership. Keep DBSCAN noise marked -1.');
            }
        }
        if ($case === 'churn') {
            $predictions = array_column($clean, 'prediction', $key);
            $tp = $correct = $positive = 0;
            $valid = true;
            foreach ($expected as &$row) {
                $prediction = $predictions[$row[$key]] ?? null;
                $valid = $valid && in_array($prediction, [0, 1], true);
                $positive += $row['churn'];
                $correct += (int) ($prediction === $row['churn']);
                $tp += (int) ($prediction === 1 && $row['churn'] === 1);
                unset($row['prediction']);
            }
            unset($row);
            $controls['totals'][0]['accuracy'] = $correct / count($expected);
            $controls['totals'][0]['recall'] = $tp / $positive;
            $add('Binary predictions', $valid, 'Each Test account needs one prediction of 0 or 1. Keep the actual churn column unchanged.');
        }
        $add('Output keys and values', $this->match($expected, $clean, $key), 'Received '.count($clean).' records. Check the grain and preserve IDs, source fields and derived columns. Inspect repeated or unmatched keys.');
        $add('Review selection', $this->match($controls['review'], $submitted['review'], $key),
            'Received '.count($submitted['review']).' review records. Revisit the selection rule for unmatched rows, alerts, noise or the Fit partition.');
        $add('Reported summary', $this->match($controls['totals'], $summary, $group), match ($case) {
            'segments' => 'Verify four method rows with feature orders. Exclude noise before computing silhouette.',
            'churn' => 'Compare the Fit mean with the reported training mean. Compute accuracy and recall using Test labels and your predictions only.',
            'monthly' => 'Check each YYYY-MM month against its signed event sum.',
            'orders' => 'Include unmatched transactions in revenue. Count missing cities after validating the join.',
            default => 'Sum signed amounts across all events, then count flagged events separately.',
        });

        return $checks;
    }

    /** @param list<array<string,mixed>> $expected
     * @param list<array<string,mixed>> $actual */
    private function match(array $expected, array $actual, ?string $key): bool
    {
        if (count($expected) !== count($actual)) {
            return false;
        }
        $rows = $key === null ? $actual : array_column($actual, null, $key);
        foreach ($expected as $i => $reference) {
            $record = $rows[$key === null ? $i : $reference[$key]] ?? [];
            foreach ($reference as $field => $value) {
                if (! array_key_exists($field, $record)) {
                    return false;
                }
                $v = $record[$field];
                if ($v === $value) {
                    continue;
                }
                if (! (is_int($value) || is_float($value)) || ! is_numeric($v) || abs((float) $v - $value) >= 0.005) {
                    return false;
                }
            }
        }

        return true;
    }
}
