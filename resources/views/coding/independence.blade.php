<x-layouts::app title="Independence progress">
    @php
        $cases=App\Coding\Independence::CASES;
        $levels=App\Coding\Independence::LEVELS;
        $url=fn($ref,$task)=>route('coding.show',['kind'=>$ref==='students'?'project':'drill','ref'=>$ref,'task'=>$task]);
    @endphp
    <div class="mx-auto max-w-4xl space-y-5">
        <h2 class="heading">Independence progress</h2>
        <section class="card space-y-3">
            <h3 class="font-bold">Suggested practice · {{ $levels[$mode] }}</h3>
            <p>{{ match($mode){
                'follow'=>'Start with a worked example and trace each decision.',
                'complete'=>'Some result checks still need corrections. Fill in a smaller step and check again.',
                'guided'=>'Use a short outline and try the task before requesting a hint.',
                'independent'=>'You have matched expected results. Try producing the tables without starter code.',
                default=>'You have matched an unaided result. Test your decisions against a client change and justify the trade-offs.'
            } }}</p>
            @if(isset($seen[$next]))<p>All cases have been opened. This is a familiar case for revision.</p>@endif
            <a class="primary" href="{{ $url($next,$mode) }}">{{ $cases[$next] }} →</a>
        </section>
        <section class="card space-y-3">
            <h3 class="font-bold">Final Python output checks</h3>
            @foreach($stats as $type=>$counts)
                <p>{{ $type==='assisted'?'Assisted':'Independent mode without hints' }} · {{ $counts['passed'] }} fully matched of {{ $counts['submitted'] }} submissions
                    @if($counts['submitted']) · {{ round(100*$counts['passed']/$counts['submitted']) }}% @endif
                </p>
            @endforeach
            <p class="muted text-sm">Independent mode includes exams and professional challenges without hints on that attempt. Familiar cases and retries count here. These checks compare submitted output and cannot establish independent mastery or prove code execution. Laravel test reports require personal or reviewer assessment.</p>
            <p>Laravel reports · {{ $manual }} awaiting self-assessment or review</p>
            <p>Unmatched result checks · {{$errors}} of {{$checked}} including previews · {{$corrections}} corrected within the same workspace</p>
            <p>{{ $hints }} playground hints · {{ $references }} attempts with a reference displayed · {{ $retries }} fresh retries</p>
            <p>Tracked solving time · {{intdiv($seconds,60)}} min {{ $seconds%60 }} s</p>
            <p class="muted text-sm">Time and reference visibility are recorded from the introduction of this tracker. Help does not deduct points.</p>
            <a class="text-link" href="{{route('coding.history')}}">Inspect checks and feedback</a>
        </section>
        <h3 class="font-bold">Choose a case and assistance level</h3>
        @foreach($cases as $ref=>$title)
            <details class="card">
                <summary class="cursor-pointer font-semibold">{{ $title }} · {{ isset($seen[$ref])?'Previously opened':'No recorded visit' }}</summary>
                <div class="mt-3 flex flex-wrap gap-3">
                    @foreach($levels as $task=>$label)
                        <a class="text-link" href="{{$url($ref,$task)}}">{{ $loop->iteration }} · {{ $label }}</a>
                    @endforeach
                </div>
            </details>
        @endforeach
    </div>
</x-layouts::app>
