<?php

namespace App\Learning;

use App\Models\CodingCheck;
use App\Models\Lesson;
use App\Models\User;

class SkillMatrix
{
    /** Representative assessment lessons, separate from full curriculum counts. */
    public const WEB = [
        'HTML' => 'first-page field-labels landmarks', 'CSS' => 'css-rule flex-layout media-rules', 'JavaScript' => 'js-events js-functions js-logic',
        'PHP' => 'php-types php-functions php-validation', 'Object-oriented programming' => 'oop-contracts oop-composition oop-visibility',
        'SQL' => 'sql-filter sql-bind sql-groups', 'Database design' => 'sql-schema sql-links model-schema',
        'Laravel routing' => 'routing-get routing-verbs routing-parameters', 'Controllers' => 'routing-controller routing-inject',
        'Blade templates' => 'blade-escape blade-layout blade-loops', 'Eloquent ORM' => 'model-many model-query model-eager',
        'CRUD operations' => 'crud-create crud-update crud-transaction', 'Authentication' => 'auth-identity auth-session',
        'Authorization' => 'auth-policy auth-abilities', 'REST APIs' => 'api-verbs api-json api-resource',
        'Filament' => 'desk-resource desk-access desk-stat', 'Debugging' => 'http-status js-console release-logs',
        'Deployment' => 'release-platform release-schema release-probe',
    ];

    public const ANALYTICS = [
        'Python programming' => 'py-types py-branches py-comprehension', 'Mathematics' => 'py-arithmetic py-shares',
        'Statistics' => 'py-averages py-dispersion py-sampling', 'NumPy' => 'py-arrays py-broadcast py-slices',
        'Pandas' => 'py-dataframe py-series py-csv-import', 'Data understanding' => 'py-variable-kinds py-quality-report',
        'Data cleaning' => 'py-missing-audit py-duplicate-proof py-validate-clean', 'Data transformation' => 'py-date-formats py-numeric-repair py-percent-text',
        'Feature engineering' => 'py-segment-features py-calendar-features', 'Data integration' => 'py-join-keys py-fanout py-group-summary',
        'Exploratory data analysis' => 'py-eda-mix py-eda-trends', 'Data visualization' => 'py-bar-view py-sales-line py-chart-dashboard',
        'Regression' => 'py-regression-errors py-r-squared', 'Classification' => 'py-churn-logit py-confusion-review',
        'K-Means' => 'py-kmeans py-centroid-update', 'DBSCAN' => 'py-density py-noise-review', 'Agglomerative clustering' => 'py-agglomerative py-cluster-linkage',
        'Divisive DIANA clustering' => 'py-diana py-distance-grid', 'Anomaly detection' => 'py-review-policy py-iqr-screen',
        'Business interpretation' => 'py-decisions py-briefing', 'Technical report writing' => 'py-report-reconcile py-report-corrections',
    ];

    private const DRILLS = ['Data cleaning' => 'digos', 'Data integration' => 'orders', 'Data visualization' => 'monthly',
        'Classification' => 'churn', 'K-Means' => 'segments', 'DBSCAN' => 'segments', 'Agglomerative clustering' => 'segments',
        'Divisive DIANA clustering' => 'segments', 'Anomaly detection' => 'unusual'];

    /** @return array<string,array<string,mixed>> */
    public function rows(User $user): array
    {
        $lessons = Lesson::where('course', true)->with('assessment:id,lesson_id')->get(['id', 'slug', 'title'])->toBase()->keyBy('slug');
        $done = $user->progress()->whereNotNull('completed_at')->pluck('lesson_id')->flip();
        $quizzes = $user->attempts()->whereNull('retry_of')->where('total', '>', 0)->latest('id')
            ->get(['score', 'total', 'assessment_id'])->unique('assessment_id')->keyBy('assessment_id');
        $work = $user->submissions()->where('verified', true)->get(['lesson_id', 'task']);
        $evidence = $this->reviews($user);
        $observations = $user->skillChallenges()->whereNotNull('closed_at')->whereNotNull('decisions')
            ->whereNotNull('started_at')->whereNotNull('submitted_at')->where('reviewer_id', '!=', $user->id)
            ->get(['skill', 'decisions', 'assisted'])->groupBy('skill');
        $rows = [];
        foreach (self::WEB + self::ANALYTICS as $skill => $slugs) {
            $anchors = $lessons->only(explode(' ', $slugs));
            $completed = $correct = $questions = $practice = $debug = 0;
            foreach ($anchors as $lesson) {
                if ($done->has($lesson->id)) {
                    $completed++;
                }
                $quiz = $quizzes->get($lesson->assessment?->id);
                if ($quiz) {
                    $correct += $quiz->score;
                    $questions += $quiz->total;
                }
                $tasks = $work->where('lesson_id', $lesson->id);
                $debug += $tasks->where('task', 'debug')->count();
                $practice += $tasks->whereNotIn('task', ['debug', 'business'])->count();
            }
            $drill = self::DRILLS[$skill] ?? null;
            $proof = $skill === 'Business interpretation' ? array_values($evidence) : array_filter([$evidence[$drill] ?? null]);
            foreach ($observations->get($skill, []) as $observed) {
                $proof[] = $observed->proof();
            }
            $practical = collect($proof)->contains('workflow', true);
            $reasoning = collect($proof)->contains('method', true);
            $business = collect($proof)->contains('business', true);
            $fresh = collect($proof)->contains('fresh', true);
            $knowledge = $questions >= 10 && $correct * 5 >= $questions * 4;
            $pass = collect($proof)->contains(fn ($p) => $p['pass'] && ($skill !== 'Business interpretation' || $p['business']));
            [$level,$next] = match (true) {
                $knowledge && $fresh => ['Independently Verified', 'Your checkpoint quiz results and a reviewed, unassisted first attempt meet the verification criteria. Maintain the skill with a different case.'],
                $knowledge && $pass => ['Proficient', 'A reviewed case passed. Demonstrate a new task without assistance and handle an unseen change with a reviewer, or pass a qualifying timed investigation.'],
                $knowledge || $pass || $practice || $debug => ['Developing', ! $knowledge ? 'Reach 80% across at least ten latest lesson questions.' : 'Add a practical pass from a designated reviewer.'],
                $completed || $questions || $proof => ['Learning', 'Complete a practical exercise and check ten lesson questions.'],
                default => ['Not Started', 'Start a linked lesson and save a first exercise.'],
            };
            $rows[$skill] = compact('anchors', 'completed', 'correct', 'questions', 'practice', 'debug', 'practical', 'reasoning', 'business', 'fresh', 'level', 'next', 'drill');
        }

        return $rows;
    }

    /** @return array<string,array<string,bool>> */
    private function reviews(User $user): array
    {
        $visits = $user->codingVisits()->where('context', 'like', 'drill/%')->orderBy('id')->get()->groupBy(fn ($v) => explode('/', $v->context)[1]);
        $workspaces = $user->codingWorkspaces()->where('context', 'like', 'drill/%')->oldest('id')->get(['id', 'context'])->groupBy(fn ($w) => explode('/', $w->context)[1]);
        $checks = CodingCheck::whereRelation('workspace', 'user_id', $user->id)->where('submitted', true)
            ->whereHas('review', fn ($q) => $q->whereNotNull('finalized_at')->where('reviewer_id', '!=', $user->id))
            ->with(['workspace:id,context,deadline', 'review'])->get(['id', 'coding_workspace_id', 'hints', 'matched', 'generation', 'created_at']);
        $result = [];
        foreach ($checks as $check) {
            [$kind,$ref,$task] = explode('/', $check->workspace->context);
            if ($kind !== 'drill' || ! $check->review) {
                continue;
            }
            $marks = $check->review->decisions;
            $workflow = ($marks['workflow'] ?? null) === 'demonstrated';
            $method = ($marks['method'] ?? null) === 'demonstrated';
            $business = ($marks['evidence'] ?? null) === 'demonstrated' && ($marks['decision'] ?? null) === 'demonstrated';
            $pass = $check->review->score >= 80 && $workflow && $method && $check->matched === true;
            $first = $visits->get($ref)?->first();
            $fresh = $pass && $business && $task === 'exam' && $check->generation === 1 && ! $check->hints
                && $check->workspace->deadline && $check->created_at->lte($check->workspace->deadline)
                && $first && $first->context === $check->workspace->context && $first->generation === 1
                && $first->created_at->lte($check->created_at) && $workspaces->get($ref)?->first()?->id === $check->coding_workspace_id;
            foreach (compact('workflow', 'method', 'business', 'pass', 'fresh') as $key => $value) {
                $result[$ref][$key] = ($result[$ref][$key] ?? false) || $value;
            }
        }

        return $result;
    }
}
