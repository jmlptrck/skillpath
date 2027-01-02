@php
    $plan=auth()->user()->studyPlans()->first();
    $day=App\Learning\StudyHistory::today()->toDateString();
    $session=$plan?auth()->user()->dailySessions()->where('day',$day)->first():null;
    $blocks=$session?->blocks??($plan && !$plan->paused ? (app(App\Learning\PersonalPlan::class)->project(auth()->user(),$plan)['days'][$day]??[]) : []);
    $pending=collect($blocks)->filter(fn($b)=>!isset($b['status']));
@endphp
<section class="card my-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h2 class="font-bold">Today’s learning</h2>
        <p class="muted text-sm">
            @if(!$plan)Choose your goals and study days to get a daily session.
            @elseif($plan->paused)Your study plan is paused.
            @elseif($session?->state==='ended')Session ended · review your summary
            @elseif($pending->isNotEmpty()){{ $pending->first()['title'] }} · {{ $pending->sum('minutes') }} min remaining
            @elseif($session)All planned blocks addressed. Save a reflection and end your session.
            @else No study blocks scheduled today.
            @endif
        </p>
    </div>
    @if(!$plan || $plan->paused)
        <a class="action" href="{{ route('plan.show') }}">{{ $plan?'Manage plan':'Create study plan' }}</a>
    @elseif(!$session && $blocks)
        <x-session-form><button class="primary" name="action" value="start">Start today’s session</button></x-session-form>
    @else
        <a class="action" href="{{route('daily.show')}}">Open daily session</a>
    @endif
</section>
