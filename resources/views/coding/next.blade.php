<x-layouts::app title="What Should I Study Next?">
    <div class="mb-5 flex flex-wrap gap-3">
        @foreach(['python'=>'Python','laravel'=>'Laravel'] as $id=>$name)
            <a class="{{ $id===$track?'primary':'action' }}" href="{{ route('coding.next',['track'=>$id]) }}" wire:navigate>{{ $name }}</a>
        @endforeach
        <a class="action" href="{{ route('review') }}" wire:navigate>Review mistakes</a>
        <a class="action" href="{{ route('coding.history') }}" wire:navigate>Coding history</a>
    </div>
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="card space-y-3">
            <h2 class="heading">What should I practice next?</h2>
            @if(!$skills)
                <p>No finalized scores for this path yet. Start with an available lesson.</p>
                @if($first)<a class="text-link" wire:navigate href="{{route('lessons.show',['lesson'=>$first->slug])}}">{{ $first->title }}</a>@endif
            @else
                <p>Due reviews come first, then topics below {{config('adaptive.target')}}%. The history below shows your latest {{config('adaptive.scores')}} comparable results, newest first.</p>
            @endif
            @if($daily)<a class="text-link block" href="{{ $daily['link'] }}" wire:navigate>Daily challenge · {{ $daily['title'] }}</a>@endif
            @if($pool)<a class="text-link block" href="{{ route('coding.weekly',compact('track')) }}" wire:navigate>Weekly mixed assessment →</a>@endif
            <p class="muted text-sm">A successful single-question retry clears that mistake. It leaves full scores unchanged. Independent passes extend review intervals to {{ implode(', ',config('adaptive.intervals')) }} days. Dates use {{ config('adaptive.timezone') }}.</p>
        </section>
        <section class="card space-y-3">
            <h2 class="heading">Resume or repair</h2>
            @forelse(array_slice($todo,0,5) as $row)
                <p><a class="text-link" href="{{ $row['link'] }}" wire:navigate>{{ $row['title'] }}</a><br><span class="muted text-sm">{{ $row['why'] }}</span></p>
            @empty
                <p>No open coding or lab work on this path.</p>
            @endforelse
            @foreach(array_slice($missed,0,5) as $row)
                <a class="text-link block" href="{{ $row['link'] }}">Missed · {{ $row['title'] }} · retry {{ $row['due'] }}</a>
            @endforeach
        </section>
    </div>
    <h2 class="heading my-5">Topic history and due reviews</h2>
    <div class="space-y-3">
        @forelse($skills as $s)
            <section class="card space-y-2">
                <h3 class="font-bold">{{ $s['title'] }} · {{ $s['label'] }}</h3>
                <p>{{ implode('%, ',array_map(fn($score)=>round($score,1),$s['scores'])) }}% · Average {{ $s['mean'] }}% · {{ $s['due']?'Due now':'Review' }} {{ $s['day'] }}</p>
                <div class="flex flex-wrap gap-4 text-sm">
                    <a class="text-link" href="{{ $s['link'] }}">Latest attempt</a>
                    @if(isset($open[$s['slug']]))
                        <a class="text-link" href="{{ route('lessons.show',['lesson'=>$s['slug']]) }}" wire:navigate>Review {{ $open[$s['slug']]->title }}</a>
                        @if($open[$s['slug']]->course)
                            <a class="text-link" href="{{ route('coding.show',['kind'=>'lesson','ref'=>$s['slug'],'task'=>'debug']) }}" wire:navigate>Try a debugging exercise</a>
                        @endif
                    @endif
                    @if(!empty($s['alternative']))<a class="text-link" href="{{route('practice.browse',['q'=>$s['alternative']])}}" wire:navigate>Practice {{ $s['alternative'] }}</a>@endif
                </div>
            </section>
        @empty
            <p class="muted">Take a quiz to begin a scored history. Work awaiting review is excluded.</p>
        @endforelse
    </div>
</x-layouts::app>
