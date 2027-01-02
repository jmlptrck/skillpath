<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientController extends Controller
{
    private const STAGES = [
        'Discovery' => 'Write the business problem, measurable outcome, constraints, functional stories and explicit exclusions. Name each role and its permissions.',
        'Schema' => 'Provide your ERD, keys, relationships, migration order, rollback plan and fictional test fixtures. Explain one constraint enforced in the database.',
        'Application' => 'Record your models, routes, controllers, validation rules and authenticated UI flows. Demonstrate one permitted action and one denied request.',
        'Change request' => 'Preserve existing records. Describe a minimal extension and any additive migration. Compare before and after behavior and explain one alternative.',
        'Acceptance' => 'Run each client acceptance check. Include inputs, expected and observed results, an invalid input and a regression test for an unchanged workflow.',
        'Handover' => 'Provide installation, authentication setup, migration, local launch, backup, rollback and deployment instructions. Identify unresolved issues.',
    ];

    /** @return array<string,array<string,string>> */
    private function catalog(): array
    {
        return File::json(resource_path('clients/catalog.json'), JSON_THROW_ON_ERROR);
    }

    public function index(Request $request): View
    {
        return view('clients.index', ['items' => $this->catalog(), 'counts' => $request->user()->projectSteps()
            ->where('project', 'like', 'client-%')->selectRaw('project,count(*) as n')->groupBy('project')->pluck('n', 'project')]);
    }

    public function show(Request $request, string $currentTeam, string $client): View
    {
        $item = $this->catalog()[$client] ?? abort(404);
        $user = $request->user();

        return view('clients.show', ['item' => $item, 'client' => $client, 'stages' => self::STAGES,
            'steps' => $user->projectSteps()->where('project', 'client-'.$client)->pluck('evidence', 'stage'),
            'reviews' => $user->caseSubmissions()->where('assignment', $client)->latest('id')->paginate(5)]);
    }

    public function record(Request $request, string $currentTeam, string $client, int $stage): RedirectResponse
    {
        abort_unless(isset($this->catalog()[$client]) && $stage >= 1 && $stage <= count(self::STAGES), 404);
        $project = 'client-'.$client;
        $steps = $request->user()->projectSteps()->where('project', $project);
        abort_unless($steps->where('stage', '<', $stage)->count() === $stage - 1, 409);
        $data = $request->validate(['evidence' => 'required|string|min:30|max:3000']);
        $request->user()->projectSteps()->updateOrCreate(compact('project', 'stage'), $data);

        return to_route('clients.show', compact('client'))->with('status', 'Milestone saved.');
    }

    public function submit(Request $request, string $currentTeam, string $client): RedirectResponse
    {
        $user = $request->user();
        abort_unless(isset($this->catalog()[$client]), 404);
        $steps = $user->projectSteps()->where('project', 'client-'.$client)->orderBy('stage')->pluck('evidence', 'stage');
        abort_unless($steps->count() === count(self::STAGES), 409);
        $input = $request->validate(['report' => 'required|file|max:1024|extensions:md,txt', 'limitations' => 'required|string|min:20|max:3000', 'confirmed' => 'accepted']);
        $text = $input['report']->get();
        if (! is_string($text) || ! mb_check_encoding($text, 'UTF-8') || str_contains($text, "\0") || mb_strlen(trim($text)) < 100) {
            return back()->withErrors(['report' => 'Attach a UTF-8 handover document containing at least 100 characters.']);
        }
        $file = $input['report']->store('submissions/clients', 'local');
        abort_unless(is_string($file), 500);
        $user->caseSubmissions()->create(['assignment' => $client, 'responses' => ['limitations' => $input['limitations']] + $steps->all(), 'files' => ['report' => $file], 'checks' => []]);

        return to_route('clients.show', compact('client'))->with('status', 'Handover saved for self-review.');
    }

    public function report(Request $request, string $currentTeam, int $submission): StreamedResponse
    {
        $row = $request->user()->caseSubmissions()->findOrFail($submission);
        $file = $row->files['report'] ?? abort(404);

        return Storage::disk('local')->download($file, 'handover.txt', ['Content-Type' => 'text/plain', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function reference(Request $request, string $currentTeam, string $client): BinaryFileResponse
    {
        $this->requireHandover($request, $client);

        return response()->download(resource_path("clients/$client.php"), $client.'.php', ['Cache-Control' => 'private, no-store']);
    }

    public function application(Request $request, string $currentTeam, string $client): BinaryFileResponse
    {
        $this->requireHandover($request, $client);

        return response()->download(resource_path("clients/$client.zip"), $client.'-application.zip', ['Cache-Control' => 'private, no-store']);
    }

    private function requireHandover(Request $request, string $client): void
    {
        abort_unless(isset($this->catalog()[$client]) && $request->user()->caseSubmissions()->where('assignment', $client)->exists(), 404);
    }
}
