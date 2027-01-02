<x-layouts::app title="Skills mastery">
    <div class="mx-auto max-w-5xl space-y-5">
        <h2 class="heading">Skills mastery</h2>
        <p>Each skill uses the linked checkpoint lessons. Knowledge counts the latest full quiz for each checkpoint. Retry questions, interview answers and diagnostic scores stay separate.</p>
        <details class="card">
            <summary class="cursor-pointer font-semibold">How classifications work</summary>
            <p class="my-2">Content completion starts Learning. A self-checked exercise, a reviewed pass or at least 80% on ten or more checkpoint questions supports Developing. Proficient requires the knowledge threshold plus all output checks, a reviewer score of 80 or higher and demonstrated workflow and method.</p>
            <p>On a timed investigation, Independently Verified also requires both interpretation criteria and a first attempt without recorded prior exposure or hints.</p>
            <p class="mt-2">Any skill can instead use an observed practical. Proficient requires the same quiz threshold plus demonstrated workflow, method and edge-case tests, including decision evidence for Business interpretation. Independent verification also requires the reviewer to witness an unassisted first attempt and a successful surprise change. This relies on human observation and local records.</p>
        </details>
        <div class="flex flex-wrap gap-4">
            <a class="text-link" href="{{route('practicals.index')}}">Observed practicals and reviewer inbox</a>
            <a class="text-link" href="{{route('coding.independence')}}">Assistance and retry history</a>
            <a class="text-link" href="{{route('portfolio.index')}}">Final exam accuracy and certificates</a>
        </div>
        @foreach(['Laravel'=>App\Learning\SkillMatrix::WEB,'Python'=>App\Learning\SkillMatrix::ANALYTICS] as $path=>$skills)
            <h3 class="font-bold">{{ $path }}</h3>
            @foreach(array_keys($skills) as $skill)
                @php($r=$rows[$skill])
                <details class="card">
                    <summary class="cursor-pointer font-semibold">{{ $skill }} · {{ $r['level'] }}</summary>
                    <dl class="my-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div><dt>Content completed</dt><dd>{{ $r['completed'] }} / {{ $r['anchors']->count() }} checkpoints</dd></div>
                        <div><dt>Theoretical knowledge</dt><dd>{{ $r['questions']?$r['correct'].' / '.$r['questions'].' correct':'No quiz evidence' }}</dd></div>
                        <div><dt>Practical programming</dt><dd>{{ $r['practice'] }} self-checked · {{ $r['practical']?'Workflow reviewed':'No verified workflow' }}</dd></div>
                        <div><dt>Independent problem-solving</dt><dd>{{ $r['fresh']?'First attempt independently verified':'No qualifying first attempt' }}</dd></div>
                        <div><dt>Debugging</dt><dd>{{ $r['debug'] }} self-checked corrections</dd></div>
                        @foreach(['reasoning'=>'Analytical reasoning','business'=>'Business interpretation'] as $key=>$title)
                            <div><dt>{{ $title }}</dt><dd>{{ $r[$key]?'Demonstrated to reviewer':'No verified evidence' }}</dd></div>
                        @endforeach
                    </dl>
                    <p>{{ $r['next'] }}</p>
                    <div class="my-2 flex flex-wrap gap-3">
                        @foreach($r['anchors'] as $lesson)
                            <a class="text-link" href="{{route('lessons.show',['lesson'=>$lesson->slug])}}">{{ $lesson->title }}</a>
                        @endforeach
                    </div>
                    @if($r['drill'])
                        <form method="post" action="{{route('coding.exam',['ref'=>$r['drill']])}}">@csrf<button class="action">Start or resume timed investigation · 30 min</button></form>
                    @elseif($skill==='Business interpretation')
                        <p>Any reviewed investigation can provide interpretation evidence.</p>
                    @endif
                    <a class="text-link" href="{{ route('practicals.index',compact('skill')) }}">Arrange an observed practical for {{ $skill }}</a>
                </details>
            @endforeach
        @endforeach
    </div>
</x-layouts::app>
