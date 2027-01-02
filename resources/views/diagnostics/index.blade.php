<x-layouts::app title="Diagnostic assessments">
    <div class="mx-auto max-w-4xl space-y-5">
        <header>
            <p class="eyebrow">Starting point</p>
            <h2 class="heading">Diagnostic assessments</h2>
            <p class="muted mt-2">Choose either path or take both. Each untimed assessment has 30 knowledge questions, 10 code readings, 5 debugging tasks and 5 situations. Return to finish later. Unanswered questions count as incorrect.</p>
        </header>
        <div class="grid gap-4 md:grid-cols-2">
            @foreach($tracks as $track=>$label)
                <section class="card space-y-4">
                    <h3 class="text-lg font-bold">{{ $label }}</h3>
                    @isset($active[$track])
                        <a class="primary" href="{{route('diagnostics.show',['exam'=>$active[$track]])}}">Resume {{ ucfirst($track) }}</a>
                    @else
                        <form action="{{ route('diagnostics.start',compact('track')) }}" method="post">@csrf
                            <button class="primary">Start {{ ucfirst($track) }} diagnostic</button>
                        </form>
                    @endisset
                    <a class="text-link block" href="{{route('lessons.show',['lesson'=>$track==='python'?'py-decisions':'first-page'])}}">Skip assessment · start at lesson one</a>
                    <x-practical-link :track="$track"/>
                </section>
            @endforeach
        </div>
        <p class="muted text-sm">This measures knowledge. Your practical work has its own checks. No lessons are marked complete or skipped and no XP is granted for placement. Retakes use the same questions, so familiarity can affect results.</p>
        <h3 class="text-lg font-bold">Past assessments</h3>
        @forelse($history as $attempt)
            <a class="card flex flex-wrap justify-between gap-2" href="{{route('diagnostics.show',['exam'=>$attempt])}}">
                <span>{{ ucfirst($attempt->subject) }} · {{ $attempt->submitted_at->timezone('Asia/Manila')->format('M j, Y H:i') }}</span>
                <span class="text-link">{{ $attempt->score }}% · {{ App\Learning\Diagnostics::level($attempt->score) }} →</span>
            </a>
        @empty
            <p class="muted">Your first submitted result will appear here.</p>
        @endforelse
        {{ $history->links() }}
    </div>
</x-layouts::app>
