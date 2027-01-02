<?php

namespace App\Http\Controllers;

use App\Learning\FinalPapers;
use App\Learning\PaperResponses;
use App\Models\Assessment;
use App\Models\FinalSitting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        foreach ($user->finalSittings()->whereNotNull('active')->where('deadline', '<=', now())->get() as $exam) {
            $this->expire($exam);
        }

        return view('finals.index', ['subjects' => FinalPapers::SUBJECTS, 'active' => $user->finalSittings()->whereNotNull('active')->pluck('id', 'subject'),
            'history' => $user->finalSittings()->whereNotNull('submitted_at')->latest('id')->paginate(10, ['id', 'subject', 'score', 'submitted_at'])]);
    }

    public function start(Request $request, string $currentTeam, string $subject, FinalPapers $papers): RedirectResponse
    {
        $data = $request->validate(['minutes' => ['required', 'integer', Rule::in([0, 30, 60, 90, 120, 180])]]);
        abort_unless(isset(FinalPapers::SUBJECTS[$subject]), 404);
        $exam = $request->user()->finalSittings()->firstOrCreate(['active' => $subject], fn () => [
            'subject' => $subject, 'answers' => [], 'flags' => [], 'paper' => $papers->draw($subject),
            'deadline' => $data['minutes'] ? now()->addMinutes((int) $data['minutes']) : null,
        ]);

        return to_route('finals.show', compact('exam'));
    }

    private function expire(FinalSitting $exam): void
    {
        if (! $exam->submitted_at && $exam->deadline?->lte(now())) {
            PaperResponses::record($exam, $exam->answers, $exam->flags, true, $exam->revision);
            $exam->refresh();
        }
    }

    public function show(Request $request, string $currentTeam, int $exam): View
    {
        $exam = $request->user()->finalSittings()->findOrFail($exam);
        $this->expire($exam);
        $title = FinalPapers::SUBJECTS[$exam->subject][0];
        $topics = [];
        if ($exam->submitted_at) {
            foreach ($exam->paper as $i => $q) {
                $topics[$q['module']] ??= [0, 0];
                $topics[$q['module']][1]++;
                if (isset($exam->answers[$i]) && Assessment::correct($q, $exam->answers[$i])) {
                    $topics[$q['module']][0]++;
                }
            }
        }

        return view('finals.show', compact('exam', 'title', 'topics'));
    }

    public function save(Request $request, string $currentTeam, int $exam): JsonResponse
    {
        $exam = $request->user()->finalSittings()->findOrFail($exam);
        abort_if($exam->submitted_at !== null, 409, 'Already submitted. Refresh for results.');
        $this->expire($exam);
        if ($exam->submitted_at) {
            return response()->json(['done' => true]);
        }

        return PaperResponses::save($request, $exam);
    }
}
