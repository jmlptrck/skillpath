<?php

namespace App\Http\Controllers;

use App\Coding\Exercises;
use App\Coding\Independence;
use App\Coding\Results;
use App\Models\CodingCheck;
use App\Models\CodingWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CodingController extends Controller
{
    public function __construct(private Exercises $exercises, private Results $results) {}

    public function exam(Request $request, string $currentTeam, string $ref): RedirectResponse
    {
        $user = $request->user();
        $exercise = $this->exercises->resolve($user, 'drill', $ref, 'exam');
        $user->codingWorkspaces()->firstOrCreate(['context' => "drill/$ref/exam/".$exercise['version']], [
            'track' => $exercise['track'], 'title' => $exercise['title'], 'source' => $exercise['starter'], 'deadline' => now()->addMinutes(30),
        ]);

        return to_route('coding.show', ['kind' => 'drill', 'ref' => $ref, 'task' => 'exam']);
    }

    private function guardMode(Request $request, string $kind, string $ref, string $task): void
    {
        if ($kind !== 'drill' || $task === 'exam') {
            return;
        }
        $locked = $request->user()->codingWorkspaces()->where('context', 'like', "drill/$ref/exam/%")->whereNull('submitted_at')->where('deadline', '>', now())->exists();
        abort_if($locked, 423, 'A timed attempt is active. Resume it in Study next.');
    }

    public function independence(Request $request, Independence $levels): View
    {
        return view('coding.independence', $levels->report($request->user()));
    }

    public function history(Request $request): View
    {
        $query = CodingCheck::whereRelation('workspace', 'user_id', $request->user()->id);
        foreach ($request->user()->codingWorkspaces()->whereNull('submitted_at')->where('deadline', '>', now())->get() as $open) {
            $ref = explode('/', $open->context)[1];
            $query->whereRelation('workspace', 'context', 'not like', "drill/$ref/%");
        }
        $checks = $query->with(['workspace', 'review'])->latest('id')->paginate(10);

        return view('coding.history', compact('checks'));
    }

    public function show(Request $request, string $currentTeam, string $kind, string $ref, string $task): View
    {
        $user = $request->user();
        $exercise = $this->exercises->resolve($user, $kind, $ref, $task);
        $this->guardMode($request, $kind, $ref, $task);
        $context = "$kind/$ref/$task/".$exercise['version'];
        $workspace = $user->codingWorkspaces()->where('context', $context)->first();
        $exam = $kind === 'drill' && $task === 'exam';
        abort_if($exam && ! $workspace, 404);
        $expired = $exam && ! $workspace->submitted_at && $workspace->deadline?->isPast();
        if ($exam) {
            $exercise['hints'] = [];
        }
        $latest = $workspace?->checks()->where('generation', $workspace->generation)->latest('id')->first();
        $endpoint = route('coding.update', compact('kind', 'ref', 'task'));
        $closed = (bool) $workspace?->submitted_at || $expired;
        $config = collect($exercise)->except(['solution', 'why', 'hints'])->all() + [
            'kind' => $kind, 'ref' => $ref, 'task' => $task, 'expired' => $expired, 'exam' => $exam,
            'seconds' => $exam && ! $closed ? max(0, $workspace->deadline?->getTimestamp() - now()->getTimestamp()) : null,
            'endpoint' => $endpoint, 'revision' => $workspace->revision ?? 0, 'closed' => $closed,
            'source' => $workspace->source ?? $exercise['starter'], 'notes' => $workspace->notes ?? '',
            'hints' => array_slice($exercise['hints'], 0, $workspace->hints ?? 0), 'available' => count($exercise['hints']),
            'previous' => $latest ? ['output' => $latest->output, 'checks' => json_decode($latest->feedback, true), 'points' => $latest->automaticPoints(), 'source' => $latest->source, 'final' => $latest->review?->score] : null,
        ];
        if ($closed && ! $expired) {
            $config += array_intersect_key($exercise, array_flip(['solution', 'why']));
        }

        $visit = null;
        if (in_array($kind, ['project', 'drill'], true)) {
            $visit = $user->codingVisits()->firstOrCreate(['context' => $context, 'generation' => $workspace->generation ?? 1]);
            if (($task === 'follow' || ($closed && ! $expired)) && ! $visit->reference_at) {
                $visit->update(['reference_at' => now()]);
            }
        }

        return view('coding.show', compact('config', 'exercise', 'workspace', 'closed', 'latest', 'visit'));
    }

    public function update(Request $request, string $currentTeam, string $kind, string $ref, string $task): JsonResponse
    {
        $user = $request->user();
        $exercise = $this->exercises->resolve($user, $kind, $ref, $task);
        $this->guardMode($request, $kind, $ref, $task);
        $data = $request->validate([
            'revision' => 'required|integer|min:0', 'version' => 'required|string|max:60',
            'code_text' => 'present|nullable|string|max:40000', 'notes' => 'nullable|string|max:4000',
            'action' => 'required|in:save,hint,check,submit,retry',
            'output' => 'required_if:action,check,submit|nullable|string|max:64000',
        ]);
        abort_unless($data['version'] === $exercise['version'], 422, 'Dataset version changed. Reopen the exercise.');
        $source = $data['code_text'] ?? '';
        $notes = $data['notes'] ?? '';
        $action = $data['action'];
        $exam = $kind === 'drill' && $task === 'exam';
        if ($exam) {
            abort_unless(in_array($action, ['save', 'submit', 'retry'], true), 403);
            $active = $user->codingWorkspaces()->where('context', "drill/$ref/exam/".$exercise['version'])->firstOrFail();
            abort_if($action !== 'retry' && $active->deadline?->isPast(), 409, 'Time is up. Reload to view the last saved draft.');
        }
        $checking = in_array($action, ['check', 'submit'], true);
        $submitted = $action === 'submit';
        abort_if($checking && trim($source) === '', 422, 'Write a solution before comparing output.');
        abort_if($submitted && mb_strlen(trim($notes)) < 10, 422, 'Explain a data decision in the scratch area before submitting.');
        abort_if($submitted && $task === 'professional' && mb_strlen(trim($notes)) < 80, 422, 'Include your assumption, a test result and a technical justification in at least 80 characters. These need human review.');
        $project = ($exercise['mode'] ?? '') === 'project';
        if ($project) {
            $tree = json_decode($source, true, 5);
            abort_unless(is_array($tree) && array_keys($tree) === $exercise['files'] && array_all($tree, static fn ($v) => is_string($v)), 422, 'Invalid project files.');
        }
        abort_if($checking && isset($exercise['mode']) && ! ($project && $submitted), 403);
        $checks = $checking && ! $project ? $this->results->inspect($data['output'], $exercise['version']) : [];
        $revision = (int) $data['revision'];

        return DB::transaction(function () use ($user, $exercise, $kind, $ref, $task, $source, $notes, $checking, $submitted, $data, $revision, $action, $checks, $exam) {
            $work = $user->codingWorkspaces()->firstOrCreate(['context' => "$kind/$ref/$task/".$exercise['version']], [
                'track' => $exercise['track'], 'title' => $exercise['title'], 'source' => '',
            ])->refresh();
            $retry = $action === 'retry';
            $timeout = $exam && ! $work->submitted_at && $work->deadline?->isPast();
            abort_if($retry !== ((bool) $work->submitted_at || $timeout), 409, 'This attempt has changed. Reopen it before continuing.');
            $hints = min(count($exercise['hints']), $work->hints + (int) ($action === 'hint'));
            abort_unless(CodingWorkspace::whereKey($work->id)->where('revision', $revision)
                ->update(['source' => $retry ? $exercise['starter'] : $source, 'revision' => $revision + 1, 'notes' => $retry ? '' : $notes,
                    'hints' => $retry ? 0 : $hints, 'generation' => $work->generation + (int) $retry, 'deadline' => $exam && $retry ? now()->addMinutes(30) : $work->deadline, 'submitted_at' => $submitted ? now() : null]) === 1, 409, 'A newer draft exists. Download this copy before reloading.');
            if ($timeout && $retry) {
                $work->checks()->create(['generation' => $work->generation, 'source' => $work->source, 'notes' => $work->notes, 'output' => 'Time expired · saved draft only', 'feedback' => '[]', 'matched' => null, 'hints' => 0, 'submitted' => false]);
            }
            $response = ['revision' => $revision + 1];
            if ($action === 'hint') {
                $response['hints'] = array_slice($exercise['hints'], 0, $hints);
            }
            if ($checking) {
                $matched = $checks === [] ? null : collect($checks)->every(fn ($c) => $c['ok']);
                $entry = $work->checks()->create(compact('source', 'notes', 'matched', 'hints', 'submitted') + ['generation' => $work->generation, 'output' => $data['output'], 'feedback' => json_encode($checks, JSON_THROW_ON_ERROR)]);
                $response += compact('matched', 'checks') + ['points' => $entry->automaticPoints()];
            }

            return response()->json($response);
        });
    }
}
