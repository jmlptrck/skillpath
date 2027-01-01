<x-layouts::app :title="$title">
    <div class="mx-auto max-w-4xl space-y-4">
        <a class="text-link" href="{{ route('finals.index') }}">← Final examinations</a>
        <h2 class="heading">{{ $title }}</h2>
        @if($exam->submitted_at)
            <p class="font-bold">{{ $exam->score }}% · {{ $exam->score>=80?'Passed':'Review recommended' }}</p>
            <div class="flex flex-wrap gap-3 text-sm">
                @foreach($topics as $module=>[$correct,$total])<span>{{ $module }} · {{ $correct }}/{{ $total }}</span>@endforeach
            </div>
            @foreach($exam->paper as $i=>$q)
                @php($matched=isset($exam->answers[$i]) && \App\Models\Assessment::correct($q,$exam->answers[$i]))
                <details class="card text-sm" @if(!$matched) open @endif>
                    <summary class="cursor-pointer font-bold">{{ $i+1 }}. {{ $q['topic'] }} · {{ $matched?'Correct':'Review' }}</summary>
                    <pre class="my-3 whitespace-pre-wrap wrap-anywhere">{{ $q['prompt'] }}</pre>
                    <p class="wrap-anywhere">Your answer · {{ $exam->answers[$i]??'Unanswered' }}</p>
                    <p class="wrap-anywhere">Expected · {{ $q['answer'] }}</p>
                    <p class="my-2">{{ $q['explanation'] }}</p>
                    <a class="text-link" href="{{route('lessons.show',['lesson'=>$q['lesson']])}}">Review lesson →</a>
                </details>
            @endforeach
        @else
            <x-question-paper :exam="$exam" :action="route('finals.save',['exam'=>$exam])" />
        @endif
    </div>
</x-layouts::app>
