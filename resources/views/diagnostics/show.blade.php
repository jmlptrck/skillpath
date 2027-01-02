<x-layouts::app :title="$title.' diagnostic'">
    <div class="mx-auto max-w-4xl space-y-4">
        <a class="text-link" href="{{route('diagnostics.index')}}">← Diagnostic assessments</a>
        <h2 class="heading">{{ $title }}</h2>
        @if(!$exam->submitted_at)
            <p class="muted text-sm">Choose one answer per question. You can leave a question blank and return. Each is worth two percentage points.</p>
            <x-question-paper :exam="$exam" :action="route('diagnostics.save',['exam'=>$exam])" :diagnostic="true"/>
        @else
            <section class="card space-y-3">
                <p class="eyebrow">Theoretical knowledge</p>
                <h3 class="text-xl font-bold">{{ $exam->score }}% · {{ $level }}</h3>
                <p>{{ $exam->score/2 }} correct out of 50. Practical ability still needs separate evidence.</p>
                @if($start)
                    <p>Start revision with <strong>module {{ $start['module'] }} · {{ $start['unit'] }}</strong>. This is the earliest module where you missed a question.</p>
                @else
                    <p>All placement questions correct. Try the practical, then check your first unfinished module.</p>
                @endif
                @if($next)
                    <a class="text-link block" href="{{route('lessons.show',['lesson'=>$next->slug])}}">Continue in prerequisite order · {{ $next->title }}</a>
                @endif
                <x-practical-link :track="$exam->subject"/>
            </section>
            <section class="card space-y-3">
                <h3 class="text-lg font-bold">Topic performance</h3>
                @if(reset($topics)['percent']===end($topics)['percent'])
                    <p>The topics are tied. There is no single strongest or weakest topic.</p>
                @else
                    <p>Strongest · {{ implode(', ',array_keys(array_filter($topics,fn($t)=>$t['percent']===max(array_column($topics,'percent'))))) }}</p>
                    <p>Weakest · {{ implode(', ',array_keys(array_filter($topics,fn($t)=>$t['percent']===min(array_column($topics,'percent'))))) }}</p>
                @endif
                @foreach($topics as $name=>$counts)
                    <div class="flex flex-wrap justify-between gap-2 text-sm"><span>{{ $name }}</span>
                        <span>{{ $counts['correct'] }}/{{ $counts['total'] }} · {{ $counts['percent'] }}%</span>
                    </div>
                @endforeach
                <p class="muted text-sm">Small question counts make these signals tentative. Confirm each with new work.</p>
            </section>
            <section class="card space-y-3">
                <h3 class="font-bold">Suggested schedule</h3>
                @forelse(array_slice($revision,0,3) as $i=>$q)
                    <p>Session {{ $i+1 }} · 30 minutes. Revisit <a class="text-link" href="{{route('lessons.show',['lesson'=>$q['lesson']])}}">{{ $q['title'] }}</a> for 10 minutes, solve its {{ $q['kind']==='Debugging'?'debugging challenge':'independent exercise' }} for 15 and explain your correction for 5.</p>
                @empty
                    <p>Spend 30 minutes attempting the practical without assistance. Use the next 20 minutes to check failures and explain your design decisions.</p>
                @endforelse
                <p class="muted text-sm">Complete locked prerequisites first. Spread longer lessons across sessions.</p>
            </section>
            <h3 class="font-bold">Answer review</h3>
            @foreach($exam->paper as $i=>$q)
                <details class="card text-sm">
                    <summary class="cursor-pointer">{{ $i+1 }} · {{ $q['topic'] }} · {{ ($exam->answers[$i]??null)===$q['answer']?'Correct':'Review' }}</summary>
                    <pre class="my-3 whitespace-pre-wrap wrap-anywhere">{{ $q['prompt'] }}</pre>
                    <p>Your answer · {{ $exam->answers[$i]??'Unanswered' }}</p>
                    <p>Expected · {{ $q['answer'] }}</p>
                    <p class="my-2">{{ $q['explanation'] }}</p>
                    <a class="text-link" href="{{route('lessons.show',['lesson'=>$q['lesson']])}}">{{ $q['title'] }}</a>
                </details>
            @endforeach
            <a class="primary" href="{{ route('plan.show') }}">Personalize your study plan</a>
            <form method="post" action="{{route('diagnostics.start',['track'=>$exam->subject])}}">@csrf<button class="action">Retake assessment</button></form>
        @endif
    </div>
</x-layouts::app>
