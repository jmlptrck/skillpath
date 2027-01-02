<x-layouts::app title="Daily session">
    @php
        $past=$day!==$today;
        $state=$past?'archived':($session?->state??'new');
        $pending=collect($blocks)->filter(fn($b)=>!isset($b['status']));
        $done=collect($blocks)->where('status','done');
        $minutes=collect($blocks)->sum('minutes');
        $percent=$minutes?round(100*$done->sum('minutes')/$minutes):0;
    @endphp
    <div class="mx-auto max-w-4xl space-y-5">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="muted text-sm">{{$day}} · Manila · {{ucfirst($state)}}</p>
                <h2 class="heading">{{$past?'Session history':'Today’s learning'}}</h2>
            </div>
            <a class="text-link" href="{{route($past?'daily.show':'plan.show')}}">{{ $past?'Return to today':'Manage study plan' }}</a>
        </header>
        @if($plan?->paused && !$past)<p>Your plan is paused. Resume it in Study plan to continue.</p>@endif
        @if($blocks || $session)
            <section class="card space-y-3">
                <div class="flex flex-wrap justify-between gap-2">
                    <strong>{{$percent}}% complete · {{$done->count()}} of {{count($blocks)}} activities</strong>
                    <span>{{ $pending->sum('minutes') }} of {{ $minutes }} planned minutes left</span>
                </div>
                <progress class="block w-full accent-indigo-600" aria-label="Planned minutes complete" value="{{$percent}}" max="100"></progress>
                <p class="muted text-sm">Check off time blocks as you study. Skipped blocks earn no completion credit. Finish each lesson and quiz on its own page to unlock later lessons and earn XP.</p>
                @if($state==='active')<x-study-tracker />@endif
                @if(!$past && $state!=='ended' && !$plan?->paused)
                    <x-session-form :session="$session">
                        @if($state==='new')<button class="primary" name="action" value="start">Start today’s session</button>
                        @else
                            <button class="primary" name="action" value="{{ $state==='paused'?'resume':'pause' }}">{{ $state==='paused'?'Resume':'Pause' }} session</button>
                            <button class="action" name="action" value="end" onclick="return confirm('End for today? Save your reflection first. Unfinished work moves to a future study day.')">End session</button>
                        @endif
                    </x-session-form>
                @endif
            </section>
            <details class="text-sm">
                <summary class="text-link cursor-pointer">How to work through a study session</summary>
                <ol class="mt-3 list-decimal space-y-1 pl-6">
                    <li>Recall one point from the previous lesson without looking.</li>
                    <li>Read the new concept and name the problem it solves.</li>
                    <li>Study the discussion and explain one unfamiliar term.</li>
                    <li>Predict the result of the worked example before reading the output.</li>
                    <li>Run the guided exercise on your computer.</li>
                    <li>Close the example and complete the independent task.</li>
                    <li>Take the knowledge check.</li>
                    <li>Revisit each missed answer and explain the correction.</li>
                    <li>Record a reflection below.</li>
                    <li>Review your summary and choose the next step.</li>
                </ol>
                <p class="mt-2">Follow the scheduled blocks for shorter sessions. A long activity can span more than one day.</p>
            </details>
            <h3 class="font-bold">Learning objectives</h3>
            @foreach($blocks as $i=>$block)
                @php
                    $url=match($block['kind']){
                        'lab'=>route($block['track']==='python'?'practice.browse':'clients.index'),
                        'checkpoint'=>route('lessons.show',['lesson'=>$block['lesson']]).'#complete',
                        'quiz'=>route('activities.show',['assessment'=>$block['quiz']]),
                        default=>route('lessons.show',['lesson'=>$block['lesson']]).match($block['kind']){'lesson'=>'#concept','code'=>'#practice','math'=>'#examples',default=>'#recap'}
                    };
                @endphp
                <article class="card space-y-2">
                    <p class="muted text-sm">{{ ucfirst($block['track']) }} · {{ $block['minutes'] }} min {{ $block['optional']?'· optional':'' }} · {{ ucfirst($block['status']??'scheduled') }}</p>
                    <h4 class="font-bold">{{ $block['title'] }}</h4>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <a class="text-link" href="{{ $url }}">{{ $block['label'] }} →</a>
                        @if(!isset($block['status']) && $state==='active')
                            <x-session-form :session="$session" :block="$i">
                                <button class="action" name="action" value="done">Mark block done</button>
                                @if($block['optional'])<button class="action" name="action" value="skip">Skip optional</button>@endif
                            </x-session-form>
                        @endif
                        @if(!isset($block['status']) && in_array($state,['new','active'],true))<x-defer-study :block="$block" :day="$day"/>@endif
                    </div>
                </article>
            @endforeach
        @else
            <p>{{ $plan?'Nothing scheduled today. Check your available days and deadline.':'Create a study plan to schedule your first session.' }}</p>
        @endif
        @if($state==='active')
            <x-session-form :session="$session">
                <label class="w-full font-semibold">Reflection · What can you do unaided? What still needs work?
                    <textarea class="field mt-2 block w-full" rows="3" maxlength="4000" name="reflection">{{old('reflection',$session->reflection)}}</textarea>
                </label>
                <button class="action" name="action" value="reflect">Save reflection</button>
            </x-session-form>
        @elseif($session?->reflection)
            <p class="whitespace-pre-wrap wrap-anywhere">{{ $session->reflection }}</p>
        @endif
        @if($summary)
            <section class="card space-y-2">
                <h3 class="font-bold">Session summary</h3>
                <p>{{ intdiv($session->seconds,60) }} min {{ $session->seconds%60 }} s of tracked study · {{ $summary['xp'] }} XP earned</p>
                <p>Completed topics · {{ $done->pluck('title')->unique()->implode(', ') ?: 'None checked off' }}</p>
                <p>Full quizzes · {{ $summary['questions'] }} questions · {{ $summary['correct'] }} correct · {{ $summary['incorrect'] }} incorrect</p>
                <p>Achievements · {{ $summary['badges']->implode(', ') ?: 'None unlocked during this session' }}</p>
                <p>Review · {{ $summary['weak']->unique()->implode(', ') ?: 'No full quizzes below 80% during this session' }}</p>
                <a class="text-link" href="{{route('review')}}">Review mistakes →</a>
            </section>
        @endif
        @if($next && !$past)<p>Next study day · {{ $nextDate }} · {{ $next[0]['title'] }}</p>@endif
        @if($history->count())
            <h3 class="font-bold">Earlier sessions</h3>
            @foreach($history as $prior)
                <a class="text-link block" href="{{route('daily.show',['day'=>$prior->day])}}">{{ $prior->day }} · {{ intdiv($prior->seconds,60) }} min</a>
            @endforeach
            {{ $history->links() }}
        @endif
    </div>
</x-layouts::app>
