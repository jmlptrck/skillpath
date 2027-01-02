<x-layouts::app title="Interview preparation">
    <div class="mx-auto max-w-4xl space-y-5">
        <h2 class="heading">Interview preparation</h2>
        <p>Practice a written answer, a short code solution or a project defense. Compare your reasoning after submission and record one improvement. No automatic grade is assigned.</p>
        <form class="card grid gap-4 sm:grid-cols-2" method="post" action="{{route('interviews.start')}}" x-data="{ mode:'mock',level:'mixed',count:5,get limit(){return (this.mode==='mock'?10:2)*(this.level==='mixed'?5:(this.level==='advanced'?1:2))} }">
            @csrf
            <label>Position<select class="field mt-1 block w-full" name="track">
                @foreach($tracks as $key=>$label)<option value="{{$key}}">{{$label}}</option>@endforeach
            </select></label>
            <label>Interview type<select class="field mt-1 block w-full" name="mode" x-model="mode" x-on:change="$nextTick(()=>count=Math.min(count,limit))">
                <option value="mock">Mock interview</option><option value="defense">Technical project defense</option>
            </select></label>
            <label>Difficulty<select class="field mt-1 block w-full" name="level" x-model="level" x-on:change="$nextTick(()=>count=Math.min(count,limit))">
                @foreach(['mixed','beginner','intermediate','advanced'] as $level)<option value="{{$level}}">{{ucfirst($level)}}</option>@endforeach
            </select></label>
            <label>Questions · up to <span x-text="limit"></span><input class="field mt-1 block w-full" type="number" name="count" required min="1" x-bind:max="limit" x-model.number="count"></label>
            <label>Time limit in minutes · 0 for untimed<input class="field mt-1 block w-full" type="number" name="minutes" value="0" min="0" max="180" required></label>
            <div class="self-end"><button class="primary">Start interview</button></div>
            @error('count')<p role="alert">{{ $message }}</p>@enderror
        </form>
        <h3 class="font-bold">Past and current interviews</h3>
        @forelse($history as $item)
            <a class="card block" href="{{ route('interviews.show',['interview'=>$item]) }}">
                <strong>{{ $tracks[$item->track] }} · {{ ucfirst($item->mode) }}</strong>
                <p>{{ $item->created_at->timezone('Asia/Manila')->format('M j, Y H:i') }} · {{ count($item->paper) }} questions · {{ $item->submitted_at || $item->deadline?->isPast()?'Review answers':'Resume' }}</p>
            </a>
        @empty
            <p class="muted">Your first interview will appear here.</p>
        @endforelse
        {{ $history->links() }}
    </div>
</x-layouts::app>
