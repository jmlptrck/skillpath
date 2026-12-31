<x-layouts::app title="Coding history">
    <div class="mb-4 flex flex-wrap justify-between gap-3">
        <h2 class="heading">Coding history</h2>
        @if(auth()->id() === config('adaptive.reviewer'))
            <a href="{{route('coding.inbox')}}" class="text-link" wire:navigate>Review requests</a>
        @endif
        <a href="{{route('coding.show',['kind'=>'drill','ref'=>'digos','task'=>'guided'])}}" class="text-link" wire:navigate>Open playground</a>
    </div>
    <p class="muted mb-4 text-sm">Checks and submissions are separate from quiz grades. A new attempt keeps your earlier work here.</p>
    @forelse($checks as $check)
        @php([$kind,$ref,$task,$version]=explode('/',$check->workspace->context))
        <details class="card mb-3 min-w-0">
            <summary class="cursor-pointer font-semibold">{{ $check->workspace->title }} · {{ $task }} · {{ $check->submitted?'Submitted':'Check' }} · {{ $check->created_at->timezone('Asia/Manila')->format('M j, Y H:i') }} PHT</summary>
            <div class="mt-3 space-y-3 text-sm">
                @if($kind==='drill' && $check->submitted)
                    <a class="text-link" href="{{ route('coding.evidence',['check'=>$check]) }}" wire:navigate>
                        {{ $check->review?->score !== null ? 'Final '.$check->review->score.'/100 · Read feedback' : ($check->review ? 'Awaiting reviewer · View request' : 'Self-assess or request review') }} →
                    </a>
                @endif
                <p>Attempt {{ $check->generation }} · {{ $version }} · {{ $check->hints }} hints · {{ $check->matched===null?'Unverified':($check->matched?'All automatic checks matched':'Review discrepancies') }}</p>
                @foreach(json_decode($check->feedback,true) as $item)
                    <p>{{ $item['label'] }} · {{ $item['ok']?'Matched':$item['detail'] }}</p>
                @endforeach
                <p class="whitespace-pre-wrap wrap-anywhere">{{ $check->notes }}</p>
                <details><summary>Submitted source</summary><pre class="max-h-80 overflow-auto whitespace-pre-wrap wrap-anywhere">{{ $check->source }}</pre></details>
                <details><summary>Reported output</summary><pre class="max-h-80 overflow-auto whitespace-pre-wrap wrap-anywhere">{{ $check->output }}</pre></details>
                <a class="text-link" href="{{ route('coding.show',compact('kind','ref','task')) }}" wire:navigate>Open current attempt →</a>
            </div>
        </details>
    @empty
        <p>No checks yet. Start a guided exercise and upload your results.</p>
    @endforelse
    {{ $checks->links() }}
</x-layouts::app>
