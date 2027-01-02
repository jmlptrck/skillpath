<x-layouts::app title="Local storage">
    <h2 class="heading">Local storage</h2>
    <p class="muted my-3 text-sm">File sizes on this installation. Custom backup locations and SQLite journal files are excluded. A temporary file may disappear after its download.</p>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($sizes as $title=>$bytes)
            <div class="card"><h3 class="text-sm">{{ $title }}</h3><p class="mt-2 text-xl font-bold">{{ number_format($bytes/1048576,2) }} MB</p></div>
        @endforeach
    </div>
    <h3 class="my-4 font-bold">Cached learner ZIP files</h3>
    <p class="mb-3 text-sm">Removing a copy makes the next download slower. This leaves the seed, settings, reference materials and submitted work intact.</p>
    @forelse($cached as $key=>$item)
        <form action="{{route('space.remove',compact('key'))}}" method="post" class="card mb-3 flex flex-wrap items-center gap-4 text-sm">
            @csrf @method('delete')
            <p>{{ substr($key,0,10) }} · {{ number_format($item['bytes']) }} bytes · {{ \Carbon\CarbonImmutable::createFromTimestamp($item['time'])->timezone('Asia/Manila')->format('M j Y H:i') }} PHT</p>
            <label><input type="checkbox" name="confirm" required> Remove this cached copy</label>
            <button class="action">Confirm removal</button>
        </form>
    @empty
        <p>No cached downloads yet.</p>
    @endforelse
</x-layouts::app>
