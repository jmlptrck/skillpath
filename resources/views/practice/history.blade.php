<x-layouts::app :title="request()->boolean('mistakes')?'Review mistakes':(request()->boolean('submitted')?'My submissions':'Practice history')">
    @include('practice.nav')
    <div class="space-y-3">
        @forelse($runs as $item)
            <a href="{{ route('practice.show',['run'=>$item]) }}" class="card block" wire:navigate>
                <div class="flex flex-wrap justify-between gap-2"><h2 class="font-bold">{{ $item->activity }} · {{ $item->title }}</h2>
                <span class="text-link">{{ !$item->submitted_at?'Resume →':($item->score===null?'Self-review →':$item->score.'% · Review →') }}</span></div>
                <p class="muted mt-2 text-sm">#{{ $item->id }} · {{ $item->mode }} · {{ $item->difficulty }} · {{ $item->version }} · Seed {{ $item->seed }} · {{ array_sum($item->hints??[]) }} hints</p>
                <p class="muted text-sm">Started {{ $item->created_at->timezone('Asia/Manila')->format('M j, Y H:i') }} PHT @if($item->submitted_at) · Submitted {{ $item->submitted_at->timezone('Asia/Manila')->format('M j, Y H:i') }} PHT @endif</p>
            </a>
        @empty
            <p class="card">No attempts match this view. <a class="text-link" href="{{ route('practice.browse') }}" wire:navigate>Browse activities</a></p>
        @endforelse
        {{ $runs->links() }}
    </div>
</x-layouts::app>
