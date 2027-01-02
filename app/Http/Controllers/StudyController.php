<?php

namespace App\Http\Controllers;

use App\Learning\LearningRewards;
use App\Learning\Performance;
use App\Learning\StudyHistory;
use App\Models\Assessment;
use App\Models\LearningPath;
use App\Models\Lesson;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudyController extends Controller
{
    public function preferences(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'free_study' => ['required_without:goal_minutes', 'boolean'],
            'goal_minutes' => ['required_without:free_study', 'integer', 'between:1,1440'],
        ]);
        $request->user()->forceFill($data)->save();

        return back()->with('status', 'Study preferences saved.');
    }

    public function pulse(Request $request, StudyHistory $history): JsonResponse
    {
        $data = $request->validate([
            'seconds' => ['required', 'integer', 'between:0,15'],
            'lesson' => ['nullable', 'integer', 'exists:lessons,id'],
            'practice' => ['nullable', 'integer', 'prohibits:lesson'],
            'visit' => ['nullable', 'integer', 'prohibits:lesson,practice'],
            'position' => ['required_with:lesson', 'integer', 'between:0,100'],
        ]);
        $learner = $request->user();
        if (isset($data['lesson'])) {
            $lesson = Lesson::findOrFail($request->integer('lesson'));
            abort_if($lesson->prerequisite($learner) !== null, 403);
            $progress = $learner->progress()->firstOrCreate(['lesson_id' => $lesson->id]);
            if (! $progress->completed_at) {
                $progress->update(['position' => $data['position'], 'opened_at' => now()]);
            }
        }

        if (isset($data['practice'])) {
            $learner->practiceRuns()->whereNull('submitted_at')->findOrFail($data['practice']);
        }

        $visit = isset($data['visit']) ? $learner->codingVisits()->findOrFail($request->integer('visit')) : null;

        return response()->json(['credited' => $history->pulse($learner, $data['seconds'], isset($data['practice']), $visit)]);
    }

    public function analytics(Request $request, StudyHistory $history, Performance $performance): View
    {
        $user = $request->user();
        $days = $history->days($user);
        $paths = LearningPath::with(['lessons' => fn ($query) => $query->withMax([
            'progress as completed_at' => fn ($progress) => $progress->where('user_id', $user->id),
        ], 'completed_at')])->get();

        return view('analytics', [
            ...$performance->report($user, $days),
            'study' => $history->summary($days),
            'paths' => $paths,
            'completed' => $paths->sum(fn ($path) => $path->completedCount()),
            'total' => $paths->sum(fn ($path) => $path->lessons->count()),
        ]);
    }

    public function calendar(Request $request, StudyHistory $history): View
    {
        $data = $request->validate(['month' => ['sometimes', 'date_format:Y-m', 'after_or_equal:2000-01', 'before:2100-01']]);
        $today = StudyHistory::today();
        $month = CarbonImmutable::parse(($data['month'] ?? $today->format('Y-m')).'-01', StudyHistory::ZONE);
        $user = $request->user();
        $days = $history->days($user);
        $date = fn ($event): string => $event->created_at->toImmutable()->setTimezone(StudyHistory::ZONE)->toDateString();
        $attempts = $user->attempts()->with('assessment')->whereBetween('created_at', [$month->utc(), $month->endOfMonth()->utc()])->get()->groupBy($date);
        $rewards = $user->rewards()->whereBetween('created_at', [$month->utc(), $month->endOfMonth()->utc()])->get()->groupBy($date);

        return view('calendar', [
            'today' => $today,
            'month' => $month,
            'days' => $days,
            'study' => $history->summary($days),
            'attempts' => $attempts,
            'rewards' => $rewards,
        ]);
    }

    public function achievements(Request $request, LearningRewards $rewards): View
    {
        return view('achievements', [
            'badges' => $rewards->badges($request->user()),
            'xp' => $request->user()->rewards()->sum('points'),
        ]);
    }

    public function review(Request $request, Performance $performance): View
    {
        $answers = $performance->answers($request->user());

        return view('review', [
            'mistakes' => $answers->where('correct', false)->filter(fn ($row) => ! $row['attempt']->retry_of),
            'retries' => $answers->filter(fn ($row) => $row['attempt']->retry_of)
                ->groupBy(fn ($row) => $row['attempt']->retry_of.':'.$row['attempt']->question_index),
        ]);
    }

    public function retry(Request $request, string $currentTeam, int $attempt, int $index): RedirectResponse
    {
        $user = $request->user();
        $original = $user->attempts()->whereNull('retry_of')->findOrFail($attempt);
        $question = ($original->questions ?? $original->assessment->questions)[$index] ?? null;
        abort_unless($question && isset($original->answers[$index]) && ! Assessment::correct($question, $original->answers[$index]), 404);
        $answer = $request->validate(['answer' => Assessment::answerRules($question)])['answer'];
        $answer = Assessment::canonical($question, $answer);
        $correct = Assessment::correct($question, $answer);
        DB::transaction(function () use ($user, $original, $index, $question, $answer, $correct) {
            $retry = $user->attempts()->create([
                'assessment_id' => $original->assessment_id,
                'retry_of' => $original->id,
                'question_index' => $index,
                'questions' => [$question],
                'answers' => [$answer],
                'score' => (int) $correct,
                'total' => 1,
            ]);
            app(LearningRewards::class)->attempt($user, $retry);
        });

        return redirect(route('review').'#mistake-'.$attempt.'-'.$index)
            ->with('status', $correct ? 'Correct! Your retry is saved.' : 'Not quite. Review the explanation and try again.');
    }
}
