<?php

namespace App\Http\Controllers;

use App\Learning\LearningRewards;
use App\Models\PracticeRun;
use App\Practice\Assessment;
use App\Practice\Catalog;
use App\Practice\Progress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class PracticeController extends Controller
{
    public function __construct(private Catalog $catalog) {}

    public function dashboard(Request $request, Progress $progress): View
    {
        return view('practice.dashboard', $progress->report($request->user()));
    }

    public function browse(Request $request): View
    {
        $request->validate(['q' => 'nullable|string|max:100', 'mode' => 'nullable|in:guided,independent', 'topic' => 'nullable|string|max:80', 'difficulty' => 'nullable|string|max:40']);
        $catalog = collect($this->catalog->all());
        $topics = $catalog->pluck('topic')->unique();
        $difficulties = $catalog->pluck('difficulty')->unique();
        $saved = DB::table('practice_bookmarks')->where('user_id', $request->user()->id)->pluck('activity');
        $passed = $request->user()->practiceRuns()->where('score', '>=', 80)->pluck('activity');
        $filtered = $catalog->filter(fn ($item, $id) => (! $request->boolean('saved') || $saved->contains($id)) &&
            (! $request->filled('topic') || $request->topic === $item['topic']) &&
            (! $request->filled('difficulty') || $request->difficulty === $item['difficulty']) &&
            str_contains(mb_strtolower($id.' '.implode(' ', $item)), mb_strtolower($request->string('q')->trim()->toString()))
        );
        $page = LengthAwarePaginator::resolveCurrentPage();
        $items = (new LengthAwarePaginator($filtered->forPage($page, 9), $filtered->count(), 9, $page, ['path' => url()->current()]))->withQueryString();

        return view('practice.browse', compact('items', 'topics', 'difficulties', 'saved', 'passed'));
    }

    public function bookmark(Request $request, string $currentTeam, string $activity): RedirectResponse
    {
        $this->catalog->find($activity);
        $key = ['user_id' => $request->user()->id, 'activity' => $activity];
        if ($request->boolean('save')) {
            DB::table('practice_bookmarks')->insertOrIgnore($key);
        } else {
            DB::table('practice_bookmarks')->where($key)->delete();
        }

        return back()->with('status', 'Bookmarks updated.');
    }

    public function history(Request $request): View
    {
        $runs = $request->user()->practiceRuns()->latest('id')
            ->when($request->boolean('submitted'), fn ($q) => $q->whereNotNull('submitted_at'))
            ->when($request->boolean('mistakes'), fn ($q) => $q->where('score', '<', 100))
            ->paginate(12)->withQueryString();

        return view('practice.history', compact('runs'));
    }

    public function start(Request $request, string $currentTeam, string $activity): RedirectResponse
    {
        $request->validate(['mode' => 'required|in:guided,independent']);
        if ($activity === 'random') {
            $activity = array_rand($this->catalog->all());
        }
        $item = $this->catalog->find($activity);
        $run = $request->user()->practiceRuns()->firstOrCreate(
            ['activity' => $activity, 'mode' => $request->mode, 'submitted_at' => null],
            array_intersect_key($item, array_flip(['version', 'title', 'topic', 'difficulty', 'seed'])));

        return to_route('practice.show', ['run' => $run]);
    }

    public function show(Request $request, string $currentTeam, int $run): View
    {
        $run = $request->user()->practiceRuns()->findOrFail($run);

        if ($run->mode === 'generator') {
            return view('practice.generated', ['run' => $run, 'brief' => $run->settings['brief'], 'config' => $run->settings['config']]);
        }

        $brief = $this->catalog->brief($run);
        $nextActivity = collect($this->catalog->all())->firstWhere('title', $brief['follow']) ? $brief['follow'] : null;

        return view('practice.show', compact('run', 'brief', 'nextActivity'));
    }

    public function hint(Request $request, string $currentTeam, int $run, int $step): RedirectResponse
    {
        $run = $request->user()->practiceRuns()->where('mode', 'guided')->whereNull('submitted_at')->findOrFail($run);
        $brief = $this->catalog->brief($run);
        abort_unless(isset($brief['tasks'][$step]), 404);
        $hints = $run->hints ?? [];
        $hints[$step] = min(3, ($hints[$step] ?? 0) + 1);
        $draft = $request->validate([
            'answers' => ['sometimes', 'array', 'list', 'size:'.count($brief['tasks'])],
            'answers.*' => 'nullable|string|max:120',
            'decision' => 'nullable|string|max:4000',
            'recommendation' => 'nullable|string|max:4000',
        ]);
        $run->fill(['hints' => $hints, 'draft' => $draft ?: $run->draft]);
        $this->saveOpenRun($run);

        return redirect()->route('practice.show', ['run' => $run])->withFragment('task-'.$step);
    }

    public function download(Request $request, string $currentTeam, int $run, string $file): BinaryFileResponse|StreamedResponse
    {
        $run = $request->user()->practiceRuns()->findOrFail($run);
        abort_if($run->mode === 'generator', 404);
        if (isset($run->files[$file])) {
            return Storage::disk('local')->download($run->files[$file], $file, ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff']);
        }
        $reference = in_array($file, ['reference.zip', 'reference_solution.ipynb', 'cleaned_dataset.csv', 'expected_results.json', 'validation_rules.json', 'data_quality_issues.json', 'chart.png'], true);
        abort_unless($reference || in_array($file, ['learner.zip', 'raw_dataset.csv', 'raw_dataset.xlsx', 'data_dictionary.xlsx', 'starter_notebook.ipynb', 'instructions.md', 'requirements.txt'], true), 404);
        abort_if($reference && ! $run->submitted_at, 403);
        $path = $this->catalog->directory($run).'/'.($reference ? 'reference' : 'learner').'.zip';
        if (str_ends_with($file, '.zip')) {
            return response()->download($path, $run->activity.'-'.$file, ['Cache-Control' => 'private, no-store']);
        }
        $zip = new ZipArchive;
        abort_unless($zip->open($path) === true, 404);
        $bytes = $zip->getFromName($file);
        $zip->close();
        abort_if($bytes === false, 404);
        if ($file === 'chart.png') {
            return response()->stream(static function () use ($bytes) {
                echo $bytes;
            }, 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store']);
        }

        return response()->streamDownload(static function () use ($bytes) {
            echo $bytes;
        }, $file, ['Cache-Control' => 'private, no-store']);
    }

    public function submit(Request $request, string $currentTeam, int $run, Assessment $grader, LearningRewards $rewards): RedirectResponse
    {
        $run = $request->user()->practiceRuns()->whereNull('submitted_at')->findOrFail($run);
        abort_if($run->mode === 'generator', 404);
        $saving = $request->input('action') === 'save';
        $independentWork = $run->difficulty === 'Intermediate' && ! $saving;
        $data = $request->validate([
            'answers' => ['required', 'array', 'list', 'size:'.count($this->catalog->brief($run)['tasks'])],
            'answers.*' => [$saving ? 'nullable' : 'required', 'string', 'max:120'],
            'decision' => [$independentWork ? 'required' : 'nullable', 'string', 'max:4000'],
            'recommendation' => [$independentWork ? 'required' : 'nullable', 'string', 'max:4000'],
            'table' => [$saving ? 'nullable' : 'required', 'file', 'max:2048', 'extensions:csv,xlsx'],
            'code' => [$independentWork ? 'required' : 'nullable', 'file', 'max:1024', 'extensions:py,ipynb'],
        ]);
        $draft = array_intersect_key($data, array_flip(['answers', 'decision', 'recommendation']));
        if ($saving) {
            $run->draft = $draft;
            $this->saveOpenRun($run);

            return back()->with('status', 'Draft saved. Attach files when ready to submit.');
        }

        if ($code = $request->file('code')) {
            $text = $code->get();
            if ($text === false || trim($text) === '' || ! mb_check_encoding($text, 'UTF-8') || str_contains($text, "\0")) {
                throw ValidationException::withMessages(['code' => 'Attach a nonempty UTF-8 source file.']);
            }
            if (strtolower($code->getClientOriginalExtension()) === 'ipynb') {
                $doc = json_decode($text, true, 64);
                if (($doc['nbformat'] ?? null) !== 4 || ! is_array($doc['cells'] ?? null) || ! array_is_list($doc['cells'])) {
                    throw ValidationException::withMessages(['code' => 'Expected a version 4 Jupyter notebook.']);
                }
                $text = '';
                foreach ($doc['cells'] as $cell) {
                    $source = $cell['source'] ?? null;
                    if (! in_array($cell['cell_type'] ?? null, ['code', 'markdown', 'raw'], true)
                        || ! (is_string($source) || is_array($source) && array_is_list($source) && array_all($source, static fn (mixed $line): bool => is_string($line)))) {
                        throw ValidationException::withMessages(['code' => 'The notebook contains an invalid cell.']);
                    }
                    if ($cell['cell_type'] === 'code') {
                        $text .= implode('', (array) $source)."\n";
                    }
                }
            }
            if (! preg_match('/^[^\S\r\n]*[^\s#]/m', $text)) {
                throw ValidationException::withMessages(['code' => 'Include your Python work in the script or a notebook code cell.']);
            }
        }

        $feedback = $grader->grade($run, $draft['answers'], $request->file('table'));
        DB::transaction(function () use ($request, $run, $draft, $feedback, $rewards) {
            abort_unless(PracticeRun::whereKey($run->id)->whereNull('submitted_at')->update([
                'submitted_at' => now(), 'score' => $feedback['score'],
            ]) === 1, 409);
            $files = [];
            foreach (['table', 'code'] as $key) {
                if ($file = $request->file($key)) {
                    $name = $key.'.'.strtolower($file->getClientOriginalExtension());
                    $path = $file->storeAs('practice/'.$run->user_id.'/'.$run->id, bin2hex(random_bytes(16)).'.bin', 'local');
                    abort_if($path === false, 500);
                    $files[$name] = $path;
                }
            }
            $run->update(compact('files', 'draft', 'feedback'));
            if ($feedback['score'] >= 80) {
                $rewards->practice($request->user(), $run->activity, $run->title);
            }
        });

        return to_route('practice.show', ['run' => $run]);
    }

    private function saveOpenRun(PracticeRun $run): void
    {
        // A submission in another tab may have locked this attempt.
        abort_unless(PracticeRun::whereKey($run->id)->whereNull('submitted_at')->update($run->getDirty()) === 1, 409);
    }
}
