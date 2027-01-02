<x-layouts::app title="Business Analyst Simulator">
    <div class="mx-auto max-w-5xl space-y-4">
        <h2 class="heading">Business Analyst Simulator</h2>
        <p class="muted">Pick a fictional client. Clarify the decision, inspect the source files and present a defensible recommendation. Your reports and evidence stay private.</p>
        <div class="grid gap-3 md:grid-cols-2">
            @foreach($cases as $id=>$case)
                <a class="card space-y-2 hover:border-indigo-500" href="{{route('simulations.show',['assignment'=>$id])}}">
                    <p class="eyebrow">{{ $id }} · {{ $case['company'] }} · {{ $counts[$id]??0 }} submitted</p>
                    <h3 class="font-bold">{{ $case['title'] }}</h3>
                    <p class="text-sm">{{ $case['request'] }}</p>
                </a>
            @endforeach
        </div>
    </div>
</x-layouts::app>
