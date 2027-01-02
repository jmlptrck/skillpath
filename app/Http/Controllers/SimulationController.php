<?php

namespace App\Http\Controllers;

use App\Practice\BusinessCases;
use App\Practice\SubmissionSource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SimulationController extends Controller
{
    public function __construct(private BusinessCases $cases) {}

    public function index(Request $request): View
    {
        return view('simulations.index', [
            'cases' => $this->cases->catalog(),
            'counts' => $request->user()->caseSubmissions()->where('assignment', 'like', 'S%')->selectRaw('assignment,count(*) as total')->groupBy('assignment')->pluck('total', 'assignment'),
        ]);
    }

    public function show(Request $request, string $currentTeam, string $assignment): View
    {
        $case = $this->cases->catalog()[$assignment] ?? abort(404);
        $attempts = $request->user()->caseSubmissions()->where('assignment', $assignment)->latest('id')->paginate(5);
        $answers = $attempts->total() ? $this->cases->answers($assignment) : null;

        return view('simulations.show', compact('assignment', 'case', 'attempts', 'answers'));
    }

    public function bundle(Request $request, string $currentTeam, string $assignment, string $pack): BinaryFileResponse
    {
        abort_unless($pack === 'assignment' || ($pack === 'reference' && $request->user()->caseSubmissions()->where('assignment', $assignment)->exists()), 404);

        return response()->download($this->cases->directory($assignment).'/'.$pack.'.zip', $assignment.'-'.$pack.'.zip');
    }

    public function file(Request $request, string $currentTeam, int $submission, string $asset): StreamedResponse
    {
        abort_unless(isset(BusinessCases::ASSETS[$asset]), 404);
        $row = $request->user()->caseSubmissions()->findOrFail($submission);
        $path = $row->files[$asset] ?? abort(404);

        return Storage::disk('local')->download($path, BusinessCases::ASSETS[$asset], ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function submit(Request $request, string $currentTeam, string $assignment): RedirectResponse
    {
        $this->cases->directory($assignment);
        $writing = array_fill_keys(array_keys(BusinessCases::WRITING), 'required|string|min:20|max:4000');
        $responses = $request->validate($writing + ['first' => 'required|numeric|between:-1000000000,1000000000', 'second' => 'required|numeric|between:-1000000000,1000000000']);
        $data = $request->validate(['table' => 'required|file|max:1024|extensions:csv',
            'code' => 'required|file|max:2048|extensions:ipynb', 'chart' => 'required|file|max:2048|extensions:png|mimes:png|dimensions:min_width=100,min_height=80,max_width=5000,max_height=5000']);
        SubmissionSource::validate($data['code']);
        $checks = $this->cases->assess($assignment, $data['table'], (float) $responses['first'], (float) $responses['second']);
        $folder = 'submissions/simulations/'.Str::uuid();
        $files = [];
        try {
            foreach (BusinessCases::ASSETS as $key => $name) {
                $files[$key] = $data[$key]->storeAs($folder, $name, 'local');
                abort_if(! $files[$key], 500, 'Unable to store the deliverable.');
            }
            $request->user()->caseSubmissions()->create(compact('assignment', 'responses', 'checks', 'files'));
        } catch (\Throwable $error) {
            foreach ($files as $file) {
                if ($file) {
                    Storage::disk('local')->delete($file);
                }
            }
            throw $error;
        }

        return to_route('simulations.show', compact('assignment'))->with('status', 'Assignment submitted. Review your evidence and compare approaches.');
    }
}
