<x-layouts::app title="Final examinations">
    <h2 class="heading">Final examinations</h2>
    <p class="muted my-3">50 randomized questions from the published curriculum · 80% to pass. Timed papers close using the last answers saved on the server.</p>
    <div class="grid gap-4 md:grid-cols-2">
        @foreach($subjects as $id=>$subject)
            <section class="card space-y-3">
                <h3 class="font-semibold">{{ $loop->iteration }}. {{ $subject[0] }}</h3>
                @if(isset($active[$id]))
                    <a class="primary" href="{{ route('finals.show',['exam'=>$active[$id]]) }}">Resume examination</a>
                @else
                    <form method="post" action="{{ route('finals.start',['subject'=>$id]) }}" class="flex flex-wrap items-center gap-3">
                        @csrf
                        <select name="minutes" class="field" aria-label="Duration for {{ $subject[0] }}">
                            @foreach([60,30,90,120,180,0] as $min)<option value="{{ $min }}">{{ $min?$min.' minutes':'Untimed' }}</option>@endforeach
                        </select>
                        <button class="action">Start exam</button>
                    </form>
                @endif
            </section>
        @endforeach
        <a class="card text-link" href="{{route('projects.show',['project'=>'practical'])}}">7. Comprehensive practical · self-assessed →</a>
    </div>
    <h3 class="my-4 text-lg font-bold">Examination history</h3>
    @forelse($history as $row)
        <a class="text-link mb-3 block" href="{{route('finals.show',['exam'=>$row])}}">{{ $row->submitted_at->timezone('Asia/Manila')->format('M d Y H:i') }} · {{ $subjects[$row->subject][0] }} · {{ $row->score }}%</a>
    @empty
        <p>No submitted examinations yet.</p>
    @endforelse
    {{ $history->links() }}
</x-layouts::app>
