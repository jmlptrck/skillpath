<?php

namespace App\Http\Controllers;

use App\Learning\PersonalPlan;
use App\Learning\StudyHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DailyController extends Controller
{
    public function show(Request $request, PersonalPlan $planner): View
    {
        $user = $request->user();
        $today = StudyHistory::today()->toDateString();
        $day = $request->validate(['day' => ['sometimes', 'date_format:Y-m-d', 'before_or_equal:'.$today]])['day'] ?? $today;
        $plan = $user->studyPlans()->first();
        $session = $user->dailySessions()->where('day', $day)->first();
        abort_if($day !== $today && ! $session, 404);
        $schedule = $plan && ! $plan->paused ? $planner->project($user, $plan)['days'] : [];
        $blocks = $session->blocks ?? ($schedule[$today] ?? []);
        $next = collect($schedule)->first(fn ($blocks, $date) => $date > $today);
        $nextDate = collect($schedule)->keys()->first(fn ($date) => $date > $today);
        $history = $user->dailySessions()->where('day', '<', $today)->orderByDesc('day')->select(['day', 'seconds'])->paginate(10);
        $summary = $session?->summary($user);

        return view('personal.day', compact('plan', 'today', 'day', 'session', 'blocks', 'summary', 'next', 'nextDate', 'history'));
    }

    public function save(Request $request, PersonalPlan $planner): RedirectResponse
    {
        $user = $request->user();
        $today = StudyHistory::today()->toDateString();
        $data = $request->validate([
            'day' => 'required|in:'.$today,
            'action' => 'required|in:start,pause,resume,end,done,skip,reflect',
            'revision' => 'required|integer|min:0',
            'block' => 'required_if:action,done,skip|integer|min:0',
            'reflection' => 'nullable|string|max:4000',
        ]);
        DB::transaction(function () use ($data, $today, $user, $planner) {
            $learner = $user->newQuery()->lockForUpdate()->findOrFail($user->id);
            $plan = $learner->studyPlans()->firstOrFail();
            $session = $learner->dailySessions()->where('day', $today)->lockForUpdate()->first();
            $action = $data['action'];
            abort_if($plan->paused && $action !== 'end', 409, 'Resume your study plan first.');
            abort_if($session !== null && $action === 'start', 409);
            if (! $session) {
                abort_unless($action === 'start', 409);
                $blocks = $planner->project($learner, $plan)['days'][$today] ?? [];
                abort_if(empty($blocks), 409, 'No work scheduled today.');
                $session = $learner->dailySessions()->make(['day' => $today, 'state' => 'new', 'blocks' => $blocks, 'windows' => [], 'revision' => 0]);
            }
            abort_if($session->revision !== (int) $data['revision'], 409, 'Your session changed in another tab. Reload before continuing.');
            if (in_array($action, ['start', 'resume', 'pause', 'end'], true)) {
                $session->transition(match ($action) {
                    'pause' => 'paused','end' => 'ended',default => 'active'
                });
                if ($session->state === 'active') {
                    $learner->forceFill(['last_pulse_at' => now()])->save();
                }
            } else {
                abort_unless($session->state === 'active', 409);
                if ($action === 'reflect') {
                    $session->reflection = $data['reflection'] ?? null;
                } else {
                    $blocks = $session->blocks;
                    $i = (int) $data['block'];
                    abort_unless(isset($blocks[$i]) && ! isset($blocks[$i]['status']), 409);
                    abort_if($action === 'skip' && ! $blocks[$i]['optional'], 422);
                    $blocks[$i]['status'] = $action === 'skip' ? 'skipped' : 'done';
                    $session->blocks = $blocks;
                }
            }
            $session->revision++;
            $session->save();
        });

        return to_route('daily.show')->with('status', 'Session saved.');
    }
}
