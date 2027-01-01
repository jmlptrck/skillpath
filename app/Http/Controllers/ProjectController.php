<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProjectController extends Controller
{
    /** @return array<string,array<string,string>> */
    private function catalog(): array
    {
        return File::json(resource_path('projects/catalog.json'), JSON_THROW_ON_ERROR);
    }

    public function index(Request $request): View
    {
        $projects = $this->catalog();
        $counts = $request->user()->projectSteps()->selectRaw('project, count(*) as total')->groupBy('project')->pluck('total', 'project');

        return view('projects.index', compact('projects', 'counts'));
    }

    public function show(Request $request, string $currentTeam, string $project): View
    {
        $item = $this->catalog()[$project] ?? abort(404);
        $steps = $request->user()->projectSteps()->where('project', $project)->orderBy('stage')->pluck('evidence', 'stage');
        $stages = $item['track'] === 'Python' ? [
            'Business objective' => 'Write the decision, owner and unit of analysis. State a measurable success criterion.',
            'Source inspection' => 'Preserve both files, reconcile row counts and extend the dictionary with key and missingness rules.',
            'Quality decisions' => 'Quantify replays and missingness. Compare results before and after each justified correction.',
            'Integration' => 'Validate key cardinality and unmatched rows. Export the analysis table and reconcile totals.',
            'Method selection' => $item['requirements'],
            'Visual explanation' => 'Choose a chart for the decision. Annotate units, dates, denominator and an important limitation.',
            'Validation' => $item['test'],
            'Executive delivery' => 'Restart and run all cells. Deliver your notebook, cleaned tables, quality log, chart and one-page decision memo.',
        ] : [
            'Requirements analysis' => 'Write role-specific stories, failure cases and a measurable acceptance test for each workflow.',
            'Database design' => 'Draw keys and cardinalities. Normalize repeated facts. Specify unique constraints, foreign keys, indexes and deletion rules.',
            'Project setup' => 'Use a new folder outside SkillPath. Record dependency versions, configure an isolated SQLite database and test environment, and create fictional factories and seeders.',
            'Backend development' => 'Implement migrations, model relationships, validation, policies and transaction boundaries. Derive totals from records.',
            'Frontend development' => 'Build keyboard-accessible forms, labelled errors, filters, pagination and empty states. Test a 320px viewport.',
            'Feature integration' => $item['requirements'],
            'Testing and debugging' => $item['test'],
            'Deployment' => 'Test a clean local install and restore. Deliver a README, ERD, sanitized code, test output, screenshots and limitations. Keep secrets and live databases out of source control.',
        ];
        $rubric = $item['track'] === 'Python' ? [10, 10, 15, 15, 20, 10, 10, 10] : [10, 15, 5, 20, 10, 15, 15, 10];

        return view('projects.show', compact('item', 'project', 'steps', 'stages', 'rubric'));
    }

    public function record(Request $request, string $currentTeam, string $project, int $stage): RedirectResponse
    {
        abort_unless(isset($this->catalog()[$project]) && $stage >= 1 && $stage <= 8, 404);
        $data = $request->validate(['evidence' => 'required|string|min:20|max:3000']);
        $request->user()->projectSteps()->updateOrCreate(compact('project', 'stage'), $data);

        return to_route('projects.show', compact('project'))->with('status', 'Evidence saved for stage '.$stage.'.');
    }

    public function download(Request $request, string $currentTeam, string $project, string $asset): BinaryFileResponse
    {
        $item = $this->catalog()[$project] ?? abort(404);
        $name = match ($item['track']) {
            'Python' => ['starter' => $project.'-starter.zip', 'reference' => $project.'-reference.zip'],
            'Laravel' => ['reference' => $project.'.php'] + match ($project) {
                'students' => ['bundle' => 'registrar-reference.zip'],
                'inventory' => ['bundle' => 'stockroom-reference.zip'],
                'complaints' => ['bundle' => 'cases-reference.zip'],
                'shop' => ['bundle' => 'store-reference.zip'],
                'filament' => ['bundle' => 'distributor-reference.zip'],
                default => [],
            },
            'Integrated' => ['starter' => 'sales-starter.zip', 'bundle' => 'sales-reference.zip', 'reference' => 'sales.php', 'python' => 'reconcile.py'],
            default => [],
        };
        abort_unless(isset($name[$asset]), 404);
        abort_if($asset !== 'starter' && ! $request->user()->projectSteps()->where('project', $project)->exists(), 403);

        return response()->download(resource_path('projects/'.$name[$asset]), $name[$asset], ['Cache-Control' => 'private, no-store']);
    }
}
