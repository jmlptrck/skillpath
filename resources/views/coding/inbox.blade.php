<x-layouts::app title="Review requests">
    <div class="mx-auto max-w-3xl space-y-4">
        <a class="text-link" href="{{ route('coding.history') }}" wire:navigate>← Coding history</a>
        <h2 class="heading">Review requests</h2>
        @if(session('reviewed'))<p role="status">{{ session('reviewed') }}</p>@endif
        <p class="muted text-sm">Only submissions shared with you in this team appear here. Reviews for your own active exam topics stay hidden until the exam closes.</p>
        @forelse($requests as $entry)
            <section class="card">
                <a class="text-link" href="{{route('coding.read',['ticket'=>$entry->ticket])}}" wire:navigate>{{ $entry->check->workspace->title }} · request #{{ $entry->id }} →</a>
                <p class="muted text-sm">Requested {{ $entry->created_at->timezone('Asia/Manila')->format('M j, Y H:i') }} PHT</p>
            </section>
        @empty
            <p>No submissions waiting for review.</p>
        @endforelse
        {{ $requests->links() }}
    </div>
</x-layouts::app>
