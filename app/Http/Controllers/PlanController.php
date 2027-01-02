<?php

namespace App\Http\Controllers;

use App\Learning\PersonalPlan;
use App\Learning\StudyHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function show(Request $request, PersonalPlan $engine): View
    {
        $user = $request->user();
        $plan = $user->studyPlans()->first();
        $schedule = $plan ? $engine->project($user, $plan) : null;
        $page = max(1, $request->integer('week', 1));

        return view('personal.plan', compact('plan', 'schedule', 'page'));
    }

    public function store(Request $request, PersonalPlan $engine): RedirectResponse
    {
        $user = $request->user();
        $today = StudyHistory::today();
        $data = $request->validate([
            'goal' => ['required', Rule::in(array_keys(PersonalPlan::GOALS))],
            'track' => ['required', Rule::in(['laravel', 'python', 'both'])],
            'style' => ['required', Rule::in(array_keys(PersonalPlan::STYLES))],
            'timeline' => ['required', Rule::in(array_keys(PersonalPlan::TIMELINES))],
            'target' => ['exclude_unless:timeline,custom', 'required', 'date_format:Y-m-d', 'after_or_equal:'.$today->toDateString(), 'before_or_equal:'.$today->addYears(5)->toDateString()],
            'minutes' => 'required|integer|min:5|max:480', 'days' => 'required|array|min:1|max:7',
            'days.*' => 'integer|distinct|between:1,7', 'restart' => 'sometimes|boolean',
        ]);
        DB::transaction(function () use ($user, $data, $engine) {
            $plan = $user->studyPlans()->lockForUpdate()->first();
            $settings = $engine->options($data, $plan);
            if (! $plan) {
                $user->studyPlans()->create(['settings' => $settings, 'deferred' => []]);
            } else {
                $plan->update(compact('settings'));
                $engine->refresh($user, $plan);
            }
        });

        return to_route('plan.show')->with('status', 'Plan saved. Completed work was preserved.');
    }

    public function adjust(Request $request, PersonalPlan $engine): RedirectResponse
    {
        $user = $request->user();
        $today = StudyHistory::today();
        $data = $request->validate(['action' => 'required|in:pause,resume,regenerate,defer',
            'key' => 'required_if:action,defer|string|max:150',
            'until' => ['required_if:action,defer', 'date_format:Y-m-d', 'after:'.$today->toDateString(), 'before_or_equal:'.$today->addYears(5)->toDateString()]]);
        DB::transaction(function () use ($data, $user, $engine, $today) {
            $plan = $user->studyPlans()->lockForUpdate()->firstOrFail();
            if ($data['action'] === 'pause') {
                $session = $user->dailySessions()->where('day', $today->toDateString())->where('state', 'active')->first();
                if ($session) {
                    $session->transition('paused');
                    $session->revision++;
                    $session->save();
                }
                $plan->update(['paused' => true]);

                return;
            }
            if ($data['action'] === 'defer') {
                $blocks = collect($engine->project($user, $plan)['days'])->flatten(1);
                $current = $user->dailySessions()->where('day', $today->toDateString())->where('state', '!=', 'ended')->first();
                abort_unless($blocks->concat($current->blocks ?? [])->contains(fn ($b) => $b['key'] === $data['key'] && ! isset($b['status'])), 422);
                if ($plan->settings['end'] && $data['until'] > $plan->settings['end']) {
                    throw ValidationException::withMessages(['until' => 'Choose a date within your plan or extend the target date.']);
                }
                $plan->deferred = [$data['key'] => $data['until']] + $plan->deferred;
            }
            if ($data['action'] === 'resume') {
                $plan->paused = false;
            }
            $plan->save();
            $engine->refresh($user, $plan);
        });

        return back()->with('status', 'Schedule updated. Resume a paused session from Today’s learning.');
    }
}
