<x-layouts::app title="Browse activities">
    @include('practice.nav')
    <form class="card mb-6 flex flex-wrap items-end gap-3" action="{{ route('practice.browse') }}">
        <label class="min-w-0 flex-1 basis-44">Search<input class="field mt-1 block w-full" name="q" type="search" value="{{ request('q') }}" placeholder="Topic, activity or ID"></label>
        @foreach(['topic'=>$topics,'difficulty'=>$difficulties,'mode'=>['guided','independent']] as $key=>$options)
            <label class="min-w-0">{{ ucfirst($key) }}
                <select name="{{ $key }}" class="field mt-1 block w-full"><option value="">All</option>
                    @foreach($options as $option)<option value="{{ $option }}" @selected(request($key)===$option)>{{ ucfirst($option) }}</option>@endforeach
                </select>
            </label>
        @endforeach
        <label><input type="checkbox" name="saved" value="1" @checked(request()->boolean('saved'))> Bookmarked</label>
        <button class="primary">Apply</button>
    </form>
    <div class="grid gap-4 lg:grid-cols-2">
        @forelse ($items as $id=>$item)
            <article class="card space-y-4">
                <div class="flex flex-wrap justify-between gap-2">
                    <p class="eyebrow">{{ $id }} · {{ $item['difficulty'] }} · {{ $passed->contains($id)?'Mastered':'Open' }}</p>
                    <form method="post" action="{{ route('practice.bookmark',['activity'=>$id]) }}">@csrf
                        <button class="text-link" name="save" value="{{ $saved->contains($id)?0:1 }}">{{ $saved->contains($id)?'Remove bookmark':'Bookmark' }}</button>
                    </form>
                </div>
                <h2 class="heading">{{ $item['title'] }}</h2>
                <p class="muted text-sm">{{ $item['topic'] }} · {{ $item['minutes'] }} min · {{ number_format($item['count']) }} records</p>
                <p>{{ $item['objective'] }}</p>
                <div class="flex flex-wrap gap-3">
                    @foreach (['guided'=>'Guided practice','independent'=>'Independent practice'] as $mode=>$label)
                        @if(!request('mode') || request('mode')===$mode) @include('practice.start',compact('id','mode','label')) @endif
                    @endforeach
                </div>
            </article>
        @empty
            <p class="card">No matching activities. <a class="text-link" href="{{ route('practice.browse') }}" wire:navigate>Clear filters</a></p>
        @endforelse
    </div>
    {{ $items->links() }}
</x-layouts::app>
