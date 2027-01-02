<?php

namespace App\Http\Controllers;

use App\Learning\Diagnostics;
use App\Learning\PaperResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiagnosticController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $active = $user->diagnostics()->whereNotNull('active')->pluck('id', 'subject');
        $history = $user->diagnostics()->whereNotNull('submitted_at')->latest('id')->paginate(12, ['id', 'subject', 'score', 'submitted_at']);

        return view('diagnostics.index', ['tracks' => Diagnostics::TRACKS, 'active' => $active, 'history' => $history]);
    }

    public function start(Request $request, string $currentTeam, string $track, Diagnostics $diagnostics): RedirectResponse
    {
        abort_unless(isset(Diagnostics::TRACKS[$track]), 404);
        $exam = $request->user()->diagnostics()->firstOrCreate(['active' => $track], fn () => [
            'subject' => $track, 'answers' => [], 'flags' => [], 'paper' => $diagnostics->draw($track),
        ]);

        return to_route('diagnostics.show', compact('exam'));
    }

    public function show(Request $request, string $currentTeam, int $exam, Diagnostics $diagnostics): View
    {
        $exam = $request->user()->diagnostics()->findOrFail($exam);

        return view('diagnostics.show', ['exam' => $exam, 'title' => Diagnostics::TRACKS[$exam->subject],
            ...($exam->submitted_at ? $diagnostics->report($exam) : [])]);
    }

    public function save(Request $request, string $currentTeam, int $exam): JsonResponse
    {
        $exam = $request->user()->diagnostics()->findOrFail($exam);
        abort_if($exam->submitted_at !== null, 409, 'This diagnostic has been submitted.');

        return PaperResponses::save($request, $exam);
    }
}
