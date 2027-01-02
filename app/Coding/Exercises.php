<?php

namespace App\Coding;

use App\Learning\CourseCatalog;
use App\Models\Assessment;
use App\Models\Lesson;
use App\Models\User;
use App\Practice\Catalog;
use Illuminate\Support\Facades\File;

class Exercises
{
    /** @return array<string,mixed> */
    public function resolve(User $user, string $kind, string $ref, string $task): array
    {
        if (in_array($kind, ['project', 'drill'], true) && $task !== 'guided' && isset(Independence::LEVELS[$task])) {
            return Independence::adapt($this->resolve($user, $kind, $ref, 'guided'), $ref, $task);
        }
        if ($kind === 'project' && $ref === 'students' && $task === 'guided') {
            $files = File::json(resource_path('coding/students.json'));
            $worked = [];
            foreach ($files['solution'] as $name => $source) {
                $worked[] = $name."\n".$source;
            }

            return ['title' => 'Student directory', 'language' => 'php', 'mode' => 'project', 'track' => 'laravel', 'version' => 'students-v1',
                'problem' => 'Build GET /students. Create and reverse two migrations in one practice file, define the Student relationship, connect the route to a controller and render escaped names in Blade. Validate names, implement create, read, update and delete operations and restrict updates to the owner.',
                'expected' => 'The page shows No students yet or an alphabetical list with Ana & Co escaped. Run verify.php after each change. Paste its output and describe a test before opening the worked files.',
                'starter' => json_encode($files['starter'], JSON_THROW_ON_ERROR), 'files' => array_keys($files['starter']),
                'solution' => implode("\n\n", $worked),
                'why' => 'The request dispatches through the local router and a controller. Blade escapes each name. Validation handles bad input. The policy checks ownership independently of form input.',
                'hints' => ['Start with migration.php, then work through verify.php in order. Never edit the live site.', 'Use Schema::create, hasMany, orderBy and Blade @forelse. Test both a permitted owner and a different user.', '$router->get("/students", [StudentController::class, "index"]);'],
            ];
        }
        if ($kind === 'lesson') {
            $lesson = Lesson::whereSlug($ref)->where('course', true)->firstOrFail();
            abort_if($lesson->prerequisite($user) !== null, 403);
            $track = $lesson->learningPath->slug;
            $guide = (new CourseCatalog($track))->lesson($ref);
            $item = $guide['tasks'][$task] ?? abort(404);
            $language = $guide['language'] ?? ($ref === 'local-server' ? 'powershell' : 'html');
            $saved = $user->submissions()->whereBelongsTo($lesson)->where('task', $task)->first();

            return ['title' => $lesson->title.' · '.$task, 'track' => $track, 'language' => $language, 'version' => 'lesson-v1',
                'help' => $ref, 'mode' => 'scratch', 'back' => route('lessons.show', ['lesson' => $ref]).'#exercise-'.$task,
                'starter' => $saved->source ?? $item['starter'], 'problem' => $item['problem'], 'expected' => $item['expected'], 'hints' => $item['hints']];
        }
        if ($kind === 'quiz' && $task === 'scratch') {
            $quiz = Assessment::whereSlug($ref)->firstOrFail();
            abort_if($quiz->requiredLesson($user) !== null, 403);
            $track = $quiz->lesson->learningPath->slug;

            return ['title' => $quiz->title, 'track' => $track, 'language' => $track === 'python' ? 'python' : 'php', 'version' => 'quiz-v1', 'mode' => 'scratch',
                'help' => $quiz->scope === 'lesson' ? $quiz->lesson->slug : null, 'problem' => $quiz->instructions, 'expected' => 'Use this private scratchpad to test your reasoning locally. Record answers on the assessment page. Keep that tab open.',
                'starter' => $track === 'python' ? '' : '<?php'."\n", 'hints' => [], 'back' => route('activities.show', ['assessment' => $ref])];
        }
        if ($kind === 'practice' && $task === 'work' && ctype_digit($ref)) {
            $run = $user->practiceRuns()->where('mode', '!=', 'generator')->findOrFail((int) $ref);
            $brief = app(Catalog::class)->brief($run);
            $starter = "import pandas as pd\n\n";
            foreach ($brief['tasks'] as $i => $t) {
                $starter .= '# '.($i + 1).'. '.str_replace("\n", ' ', $t['question'])."\n\n";
            }

            return ['title' => $run->activity.' · '.$run->title, 'version' => $run->activity.'-'.$run->version, 'track' => 'python',
                'help' => $run->mode === 'guided' || $run->submitted_at ? $brief['lesson'] : null,
                'language' => 'python', 'starter' => $starter, 'mode' => 'scratch', 'problem' => $brief['scenario'].' '.$brief['objective'],
                'expected' => 'Extract the learner ZIP beside this notebook. Export '.$brief['export'].' and return to your attempt for official checks and submission.',
                'back' => route('practice.show', ['run' => $run]), 'hints' => [], 'dataset' => route('practice.download', ['run' => $run, 'file' => 'learner.zip']),
                'preview' => $brief['preview'], 'fields' => array_keys($brief['dictionary']), 'count' => $brief['count']];
        }
        abort_unless($kind === 'drill' && in_array($task, ['guided', 'independent', 'exam'], true), 404);
        if ($ref !== 'digos') {
            $item = File::json(resource_path('coding/cases.json'))[$ref] ?? abort(404);
            unset($item['controls']);

            return $item;
        }
        $raw = File::get(resource_path('coding/digos.csv'));

        return [
            'title' => 'Digos branch sales', 'language' => 'python', 'track' => 'python', 'version' => 'digos-v1',
            'problem' => 'Reconcile net sales in pesos by branch. The same transaction ID denotes one event. Set aside blank prices for review, retain legitimate returns and normalize labels. Explain one decision in your notes.',
            'starter' => File::get(resource_path('coding/digos.py')),
            'setup' => "import pandas as pd\nfrom io import StringIO\ndataset_version = 'digos-v1'\nraw = pd.read_csv(StringIO(".json_encode($raw).'))',
            'export' => File::get(resource_path('coding/export.py')),
            'raw' => $raw,
            'dictionary' => ['transaction_id' => 'Unique event key. Identical copies are accidental duplicates.', 'branch' => 'Store name, possibly padded or in lower case.', 'quantity' => 'Signed units. Negative means returned.', 'unit_price' => 'Pesos per unit. A blank needs review.'],
            'expected' => 'Keep raw unchanged. Produce clean with all source columns and net_sales, review with the original fields and a reason explaining the missing price, and totals with branch and net_sales. Export result.json and clean.csv.',
            'hints' => ['Inspect matching IDs and compare every field before removing a copy. A refund reduces sales.', 'Use drop_duplicates on confirmed replays, str.strip and str.title on labels, and isna to set aside missing prices.', 'clean["net_sales"] = clean.quantity * clean.unit_price. Group by branch with as_index=False and sum net_sales.'],
            'solution' => File::get(resource_path('coding/digos-reference.py')),
            'why' => 'T02 was retransmitted. T04 reverses ₱125. T05 stays unpriced and separate. Digos contributes ₱225 and Davao ₱300 for ₱525 in known net sales.',
        ];
    }
}
