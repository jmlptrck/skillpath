<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Process;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WorkbenchController extends Controller
{
    private const OPERATIONS = [
        'duplicates' => 'Remove identical original rows only after confirming a retransmission. Matching IDs alone are insufficient.',
        'spaces' => 'Trim site labels so the same branch groups together.',
        'category' => 'Restore known capitalization while preserving unknown categories for review.',
        'currency' => 'Parse peso amounts and commas. Invalid or absent prices stay missing.',
        'rates' => 'Convert percentages to fractions without dividing existing fractions again.',
        'quantity' => 'Parse recorded unit counts. Investigate negative quantities separately.',
        'dates' => 'Parse ISO and day-first dates. Flag impossible dates as missing.',
        'invalid' => 'Replace numeric discounts outside zero to one with missing values after parsing percentages.',
        'missing' => 'Flag rows with missing fields. Repeat after conversions to refresh the indicator.',
        'outliers' => 'Flag unusual signed totals using the 1.5 IQR fences. Preserve credits and approved bulk sales.',
        'calculate' => 'Reconstruct signed net using standard units, price and valid discount. Compare with the recorded amount.',
        'rename' => 'Rename evidence to source_note without changing the annotations.',
        'features' => 'Keep the event key and four numeric candidates for inspection. Exclude the key from models. Undo to resume cleaning.',
    ];

    /** @param array<string,mixed> $params
     * @return array<string,mixed> */
    private function calculate(string $mode, array $params): array
    {
        $python = config('practice.analytics');
        if (! is_file($python)) {
            throw ValidationException::withMessages(['worker' => 'Run Setup-SkillPath.bat to install the course environment.']);
        }
        $result = Process::timeout(45)->env(['OMP_NUM_THREADS' => '1', 'OPENBLAS_NUM_THREADS' => '1'])
            ->input(json_encode(compact('mode', 'params'), JSON_THROW_ON_ERROR))
            ->run([$python, '-I', '-B', '-X', 'utf8', resource_path('practice/workbench.py')]);
        abort_unless($result->successful(), 503, 'The local analysis helper could not finish. Check the course Python environment.');

        return json_decode($result->output(), true, flags: JSON_THROW_ON_ERROR);
    }

    public function cluster(Request $request): View
    {
        $params = ['features' => ['orders', 'basket_php'], 'scale' => 'standard', 'k' => 3, 'eps' => 0.4, 'min_samples' => 5, 'linkage' => 'ward'];
        $result = null;
        if ($request->isMethod('post')) {
            $data = $request->validate(['features' => 'required|array|list|min:1|max:2', 'features.*' => 'required|string|distinct|in:orders,basket_php',
                'scale' => 'required|in:standard,minmax,none', 'k' => 'required|integer|between:2,8', 'eps' => 'required|numeric|between:0.001,1000',
                'min_samples' => 'required|integer|between:2,100', 'linkage' => 'required|in:single,complete,average,ward']);
            $params = ['features' => $data['features'], 'scale' => $data['scale'], 'k' => (int) $data['k'], 'eps' => (float) $data['eps'], 'min_samples' => (int) $data['min_samples'], 'linkage' => $data['linkage']];
            $result = $this->calculate('cluster', $params);
        }

        return view('practice.clusters', compact('params', 'result'));
    }

    public function clean(Request $request, string $currentTeam, int $run): View|RedirectResponse|Response
    {
        $attempt = $request->user()->practiceRuns()->where('mode', 'generator')->findOrFail($run);
        $key = 'ledger.'.$request->user()->id.'.'.$run;
        $state = $request->session()->get($key, ['steps' => [], 'redo' => [], 'revision' => 0]);
        if ($request->isMethod('post')) {
            $data = $request->validate(['revision' => 'required|integer', 'action' => 'required|in:apply,undo,redo,reset', 'decision' => 'required_if:action,apply|nullable|string|min:8|max:500',
                'op' => ['required_if:action,apply', 'nullable', 'string', Rule::in(array_keys(self::OPERATIONS))]]);
            abort_if((int) $data['revision'] !== $state['revision'], 409, 'Reopen to view the latest steps.');
            switch ($data['action']) {
                case 'apply':
                    abort_if(count($state['steps']) >= 25 || in_array('features', array_column($state['steps'], 'op'), true), 409, 'Undo the last step to continue.');
                    $state['steps'][] = ['op' => $data['op'], 'decision' => $data['decision']];
                    $state['redo'] = [];
                    break;
                case 'undo':
                    if ($state['steps']) {
                        $state['redo'][] = array_pop($state['steps']);
                    }
                    break;
                case 'redo':
                    if ($state['redo']) {
                        $state['steps'][] = array_pop($state['redo']);
                    }
                    break;
                case 'reset':
                    $request->validate(['confirm' => 'accepted']);
                    $state['steps'] = $state['redo'] = [];
            }
            $state['revision']++;
            $request->session()->put($key, $state);

            return to_route('practice.clean', compact('run'));
        }
        $format = $request->query('export');
        abort_unless(in_array($format, [null, 'csv', 'xlsx', 'py', 'json', 'ipynb'], true), 404);
        $result = $this->calculate('clean', ['cfg' => $attempt->settings['config'], 'ops' => array_column($state['steps'], 'op'), 'export' => in_array($format, ['csv', 'xlsx'], true) ? $format : null]);
        if ($format !== null) {
            $body = match ($format) {
                'py' => $result['script'],
                'json' => json_encode(['run' => $run, 'steps' => $state['steps']], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
                'ipynb' => json_encode(['nbformat' => 4, 'nbformat_minor' => 4, 'metadata' => (object) [],
                    'cells' => [['cell_type' => 'markdown', 'metadata' => (object) [], 'source' => 'Extract the original learner ZIP beside this notebook. Run this cell to reproduce your cleaning steps.'],
                        ['cell_type' => 'code', 'metadata' => (object) [], 'outputs' => [], 'execution_count' => null, 'source' => $result['script']]]], JSON_THROW_ON_ERROR),
                default => base64_decode($result['content'], true),
            };

            return response($body, 200, ['Content-Type' => 'application/octet-stream', 'Content-Disposition' => 'attachment; filename="ledger-'.$run.'.'.$format.'"', 'Cache-Control' => 'private, no-store']);
        }

        return view('practice.clean', compact('run', 'attempt', 'result', 'state') + ['options' => self::OPERATIONS]);
    }
}
