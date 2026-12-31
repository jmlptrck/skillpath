<?php

namespace App\Coding;

class ReviewRubric
{
    public const LESSONS = [
        'digos' => 'py-duplicate-proof', 'orders' => 'py-join-keys', 'monthly' => 'py-eda-trends',
        'segments' => 'py-cluster-policy', 'churn' => 'py-ml-split', 'unusual' => 'py-review-policy',
    ];

    public const MARKS = ['demonstrated' => 10, 'partial' => 5, 'missing' => 0];

    /** @return array<string,string> */
    public static function criteria(string $ref): array
    {
        [$method, $meaning] = match ($ref) {
            'digos' => ['Handles confirmed copies, returns and unknown prices as distinct events or issues.', 'Explains how a specific cleaning decision affects known net sales.'],
            'orders' => ['Checks join cardinality and keeps unmatched order IDs visible.', 'Explains the risk of double counting or losing sales in a customer join.'],
            'monthly' => ['Groups by calendar month, sorts chronologically and plots labelled totals.', 'Interprets a specific change in the trend without claiming an unsupported cause.'],
            'segments' => ['Compares all four methods on the required feature and handles noise explicitly.', 'Explains how customer G changes the choice of method and identifies a limitation.'],
            'churn' => ['Splits before fitting preprocessing and evaluates unseen cases without target leakage.', 'Interprets a prediction error in terms of retention costs or missed customers.'],
            'unusual' => ['Applies a reproducible flagging rule while preserving the original events.', 'Explains why a flagged event needs investigation and what evidence to request.'],
            default => abort(404),
        };

        return [
            'workflow' => 'Code · Derives the submitted results from the inputs using readable, reproducible steps.',
            'method' => 'Code · '.$method,
            'evidence' => 'Interpretation · Cites an observed figure or record with its correct business meaning.',
            'decision' => 'Interpretation · '.$meaning,
        ];
    }

    /** @param array<string,string> $decisions */
    public static function points(array $decisions): int
    {
        return array_sum(array_map(fn (string $choice) => self::MARKS[$choice], $decisions));
    }
}
