<x-layouts::app title="Study plan">
    @php
        $options=$plan?->settings??[];
        $days=old('days',$options['days']??[1,2,3,4,5]);
        $today=App\Learning\StudyHistory::today();
    @endphp
    <div class="mx-auto max-w-5xl space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="heading">Study plan</h2>
            <a class="text-link" href="{{ route('diagnostics.index') }}">Check your starting point →</a>
        </div>
        <details class="card" @if(!$plan||$errors->any()) open @endif>
            <summary class="cursor-pointer font-bold">{{ $plan?'Edit availability and goals':'Build a personal schedule' }}</summary>
            <form method="post" action="{{route('plan.save')}}" class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                @foreach(['goal'=>['Learning objective',App\Learning\PersonalPlan::GOALS],'track'=>['Path for exam, job, project or weakness goals',['both'=>'Both paths','laravel'=>'Laravel','python'=>'Python']],'style'=>['Learning preference',App\Learning\PersonalPlan::STYLES],'timeline'=>['Timeline',App\Learning\PersonalPlan::TIMELINES]] as $name=>[$label,$choices])
                    <label class="text-sm font-semibold">{{ $label }}
                        <select class="field mt-1 block w-full" name="{{ $name }}">
                            @foreach($choices as $value=>$text)
                                <option value="{{ $value }}" @selected((string)old($name,$options[$name]??(['goal'=>'both','track'=>'both','style'=>'balanced','timeline'=>'90'][$name]))===(string)$value)>{{ $text }}</option>
                            @endforeach
                        </select>
                    </label>
                @endforeach
                <label class="text-sm font-semibold">Custom target date
                    <input type="date" class="field mt-1 block w-full" name="target" min="{{$today->toDateString()}}" value="{{old('target',$options['end']??'')}}">
                </label>
                <label class="text-sm font-semibold">Minutes per study day · 5 to 480
                    <input type="number" list="durations" required min="5" max="480" name="minutes" class="field mt-1 block w-full" value="{{old('minutes',$options['minutes']??60)}}">
                    <datalist id="durations">@foreach([15,30,45,60,120,180,240] as $n)<option value="{{ $n }}"></option>@endforeach</datalist>
                </label>
                <fieldset class="sm:col-span-2">
                    <legend class="mb-2 font-semibold">Available days · Manila time</legend>
                    <div class="flex flex-wrap gap-3">
                        @foreach(App\Learning\PersonalPlan::DAYS as $id=>$name)
                            <label><input type="checkbox" name="days[]" value="{{$id}}" @checked(in_array($id,(array)$days))> {{ $name }}</label>
                        @endforeach
                    </div>
                </fieldset>
                @if($plan)<label class="text-sm sm:col-span-2"><input type="checkbox" name="restart" value="1"> Restart the selected fixed timeline from today. Saved work stays in history.</label>@endif
                <div><button class="primary">{{ $plan?'Save and rebuild future activities':'Generate study plan' }}</button></div>
            </form>
        </details>
        @if($plan)
            <section class="card space-y-3">
                <h3 class="font-bold">{{ App\Learning\PersonalPlan::GOALS[$options['goal']] }} · {{ $plan->paused?'Paused':'Active' }}</h3>
                <p>{{ $options['minutes'] }} min per study day · {{ $options['end']?'Target '.$options['end']:'Self-paced · next 90 days' }} · {{App\Learning\PersonalPlan::STYLES[$options['style']]}}</p>
                <p>{{ number_format($schedule['scheduled']) }} minutes scheduled from {{ number_format($schedule['capacity']) }} minutes available. {{ number_format(max(0,$schedule['remaining']-$schedule['scheduled'])) }} minutes of estimated work remain beyond this schedule.</p>
                <p class="muted text-sm">Estimates include practice and assessment time. Passing and practical mastery depend on your work. Missed tasks move to the next available day within your limit. Rescheduling a task also moves later work that depends on it.</p>
                @foreach($schedule['reasons'] as $track=>$reason)
                    <p class="text-sm"><strong>{{ucfirst($track)}}</strong> · {{ $reason['level'] }} · {{ $reason['weak'] }} diagnostic lessons to reinforce · {{ $reason['review'] }} review signals</p>
                @endforeach
                <form action="{{route('plan.adjust')}}" method="post" class="flex flex-wrap gap-2">@csrf
                    <a class="primary" href="{{route('daily.show')}}">Today’s learning</a>
                    <button class="action" name="action" value="{{$plan->paused?'resume':'pause'}}">{{ $plan->paused?'Resume plan':'Pause plan' }}</button>
                    <button class="action" name="action" value="regenerate">Regenerate future activities</button>
                </form>
            </section>
            <h3 class="font-bold">Upcoming study days</h3>
            @forelse(array_slice($schedule['days'],($page-1)*7,7,true) as $day=>$blocks)
                <details class="card" @if($loop->first) open @endif>
                    <summary class="cursor-pointer font-bold">{{ \Carbon\CarbonImmutable::parse($day)->format('D, M j Y') }} · {{array_sum(array_column($blocks,'minutes'))}} min</summary>
                    @foreach($blocks as $block)
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-400/25 pt-3 text-sm">
                            <div class="min-w-0"><strong>{{ucfirst($block['track'])}} · {{$block['title']}}</strong>
                                <p>{{ $block['label'] }} · {{$block['minutes']}} min</p>
                            </div>
                            <x-defer-study :block="$block" :day="$day"/>
                        </div>
                    @endforeach
                </details>
            @empty
                <p class="muted">No more work fits in this window. Check your deadline, available days and completed lessons.</p>
            @endforelse
            <nav class="flex flex-wrap gap-4">
                @if($page>1)<a class="text-link" href="{{route('plan.show',['week'=>$page-1])}}">← Previous days</a>@endif
                @if($page*7<count($schedule['days']))<a class="text-link" href="{{route('plan.show',['week'=>$page+1])}}">Next days →</a>@endif
            </nav>
        @endif
    </div>
</x-layouts::app>
