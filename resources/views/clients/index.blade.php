<x-layouts::app title="Client Project Simulator">
    <div class="mx-auto max-w-5xl space-y-4">
        <h2 class="heading">Client Project Simulator</h2>
        <p>Choose a fictional client. Build in a separate practice directory with a private test database. Expect a change after your initial implementation.</p>
        <div class="grid gap-3 md:grid-cols-2">
            @foreach($items as $client=>$item)
                <a class="card space-y-2 hover:border-indigo-500" href="{{route('clients.show',compact('client'))}}">
                    <p class="eyebrow">{{ $item['name'] }} · {{ $counts['client-'.$client]??0 }}/6 milestones</p>
                    <h3 class="font-bold">{{ $item['title'] }}</h3>
                    <p class="text-sm">{{ $item['request'] }}</p>
                </a>
            @endforeach
        </div>
    </div>
</x-layouts::app>
