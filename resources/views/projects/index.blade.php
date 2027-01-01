<x-layouts::app title="Capstone projects">
    <header class="mb-5 space-y-2">
        <h2 class="heading">Capstone projects</h2>
        <p class="muted">Choose a brief. Save evidence at each milestone, then use the rubric for self-review.</p>
    </header>
    @foreach(collect($projects)->groupBy('track',true) as $track=>$group)
        <h3 class="mb-3 mt-6 text-lg font-bold">{{ $track }} · {{ count($group) }}</h3>
        <div class="grid gap-4 md:grid-cols-2">
            @foreach($group as $key=>$item)
                <article class="card flex min-w-0 flex-col gap-3">
                    <a href="{{ route('projects.show',['project'=>$key]) }}" class="text-link font-bold" wire:navigate>{{ $item['title'] }} →</a>
                    <p class="text-sm">{{ $item['scenario'] }}</p>
                    <div class="mt-auto flex items-center gap-3 text-sm">
                        <progress class="h-2 flex-1 accent-indigo-600" aria-label="Stages recorded" value="{{ $counts[$key]??0 }}" max="8"></progress>
                        {{ $counts[$key]??0 }}/8 stages
                    </div>
                </article>
            @endforeach
        </div>
    @endforeach
</x-layouts::app>
