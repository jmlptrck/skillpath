<?php

namespace App\Coding;

use App\Models\User;
use Illuminate\Support\Facades\File;

class Independence
{
    public const LEVELS = ['follow' => 'Follow along', 'complete' => 'Complete the code', 'guided' => 'Guided problem-solving', 'independent' => 'Independent problem-solving', 'professional' => 'Professional challenge'];

    public const CASES = [
        'digos' => 'Digos branch sales', 'orders' => 'Reconcile orders', 'monthly' => 'Monthly performance', 'unusual' => 'Unusual sales',
        'churn' => 'Churn prediction', 'segments' => 'Customer segmentation', 'students' => 'Laravel student directory',
    ];

    /** Gap, client uncertainty and test to justify. */
    private const TASKS = [
        'digos' => ['clean = raw.drop_duplicates().copy()'."\n".'clean["branch"] = clean.branch.str.strip().str.title()'."\n".'review = clean[____].copy()', 'Finance wants today’s net figure before the missing receipt arrives. Decide what can be published. Test the effect of dropping a return and explain your treatment of unpriced items.'],
        'orders' => ['clean = raw.merge(customers, how=____, on="customer", validate="many_to_one")', 'Management wants sales by city but a customer is absent from the register. Agree on what qualifies as unallocated. Demonstrate how a repeated register key affects totals.'],
        'monthly' => ['clean = raw.copy()'."\n".'month = pd.to_datetime(clean.day).dt.strftime(____)', 'A manager suspects a promotion lifted demand. Explain the limits of this series and test your reporting periods across a year boundary. Specify the extra evidence you would request.'],
        'unusual' => ['clean = raw.copy()'."\n".'review = clean[clean.net_php.____() > 1000].copy()', 'The owner wants to stop unusual transactions automatically. Test exact boundary cases and a refund. Propose a review process that protects legitimate bulk purchases.'],
        'churn' => ['review = raw[raw.split == "Fit"].copy()'."\n".'clean = raw[____].copy()', 'Retention can call only a few customers. Propose how to allocate calls given unknown costs. Show how you checked for overlap and explain why a correct classification can still have low business value.'],
        'segments' => ['X = raw[[____]].to_numpy()'."\n".'clean = raw.copy()', 'Marketing wants a stable VIP list from a tiny sample. Test sensitivity to a small change in order frequency. Explain your handling of noise and whether an outreach pilot is defensible.'],
        'students' => ['', 'The registrar now wants temporary assistants to help with corrections. Specify the minimum permissions, test cross-owner updates, and explain how to roll back without losing existing records.'],
    ];

    public static function unaided(string $task): bool
    {
        return in_array($task, ['independent', 'professional', 'exam'], true);
    }

    /** @param array<string,mixed> $exercise
     * @return array<string,mixed> */
    public static function adapt(array $exercise, string $ref, string $task): array
    {
        if ($task === 'exam' || $task === 'guided') {
            return $exercise;
        }
        [$gap,$uncertainty] = self::TASKS[$ref];
        if ($ref === 'students') {
            $project = File::json(resource_path('coding/students.json'));
            $files = $project['starter'];
            if ($task === 'follow') {
                $files = $project['solution'];
            }
            if ($task === 'complete') {
                foreach (['routes.php', 'models.php', 'migration.php'] as $file) {
                    $files[$file] = $project['solution'][$file];
                }
            }
            if (self::unaided($task)) {
                foreach ($files as $name => $source) {
                    if (! in_array($name, ['verify.php', 'README.md'], true)) {
                        $files[$name] = str_ends_with($name, '.blade.php') ? '' : "<?php\n";
                    }
                }
            }
            $exercise['starter'] = json_encode($files, JSON_THROW_ON_ERROR);
        } else {
            $exercise['starter'] = match ($task) {
                'follow' => $exercise['solution'],
                'complete' => $gap."\n# Replace ____ and finish the required tables before exporting.\n",
                default => '',
            };
        }
        $exercise['problem'] .= ' '.match ($task) {
            'follow' => 'Trace the worked files in order. Predict the output, run locally, then change one input and compare. '.$exercise['why'],
            'complete' => $ref === 'students' ? 'Keep the supplied schema, model and route. Complete the remaining files and run verify.php.' : 'Fill the blank and complete the analysis. '.$exercise['hints'][0],
            'professional' => $uncertainty.' Include your assumptions, a test result and a written justification in your notes.',
            default => 'Plan your own steps and record the reasoning before comparing results.',
        };
        if ($task === 'professional') {
            $exercise['hints'] = [];
        }

        return $exercise;
    }

    /** @return array<string,mixed> */
    public function report(User $user): array
    {
        $visits = $user->codingVisits()->get();
        $works = $user->codingWorkspaces()->where(fn ($q) => $q->where('context', 'like', 'drill/%')->orWhere('context', 'like', 'project/students/%'))
            ->with(['checks' => fn ($q) => $q->select(['id', 'coding_workspace_id', 'matched', 'hints', 'submitted', 'generation'])->orderBy('id')])
            ->get(['id', 'context', 'generation', 'hints']);
        $stats = ['assisted' => ['submitted' => 0, 'passed' => 0], 'unaided' => ['submitted' => 0, 'passed' => 0]];
        $hints = $retries = $errors = $corrections = $checked = $manual = 0;
        $seen = [];
        foreach ($visits as $visit) {
            $seen[explode('/', $visit->context)[1]] = true;
        }
        foreach ($works as $work) {
            [, $ref,$mode] = explode('/', $work->context);
            $seen[$ref] = true;
            $retries += $work->generation - 1;
            $hints += $work->hints;
            $failed = false;
            foreach ($work->checks->groupBy('generation') as $generation => $checks) {
                if ($generation != $work->generation) {
                    $hints += $checks->max('hints');
                }
                foreach ($checks as $check) {
                    if ($check->matched === null) {
                        if ($check->submitted) {
                            $manual++;
                        }

                        continue;
                    }
                    $checked++;
                    if (! $check->matched) {
                        $failed = true;
                        $errors++;
                    } elseif ($failed) {
                        $corrections++;
                        $failed = false;
                    }
                    if (! $check->submitted) {
                        continue;
                    }
                    $type = self::unaided($mode) && ! $check->hints ? 'unaided' : 'assisted';
                    $stats[$type]['submitted']++;
                    if ($check->matched) {
                        $stats[$type]['passed']++;
                    }
                }
            }
        }
        $next = array_key_first(array_diff_key(self::CASES, $seen)) ?? 'digos';
        $mode = match (true) {
            ! $seen => 'follow',
            $errors > $corrections && ! $stats['unaided']['passed'] => 'complete',
            $stats['unaided']['passed'] > 0 && $hints === 0 => 'professional',
            $stats['assisted']['passed'] > 0 || $stats['unaided']['passed'] > 0 => 'independent',
            default => 'guided'
        };

        return compact('stats', 'errors', 'corrections', 'retries', 'hints', 'checked', 'manual', 'next', 'mode', 'seen') + [
            'seconds' => $visits->sum('seconds'), 'references' => $visits->whereNotNull('reference_at')->count(),
        ];
    }
}
