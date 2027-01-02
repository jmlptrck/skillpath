<nav class="mb-6 flex flex-wrap gap-x-5 gap-y-3 text-sm" aria-label="Practice Lab">
    <a class="text-link" href="{{route('practice.clusters')}}">Clustering lab</a>
    @foreach (['Dashboard'=>['practice.dashboard'], 'Browse activities'=>['practice.browse'], 'Guided practice'=>['practice.browse',['mode'=>'guided']], 'Independent practice'=>['practice.browse',['mode'=>'independent']], 'Bookmarks'=>['practice.browse',['saved'=>1]], 'My submissions'=>['practice.history',['submitted'=>1]], 'Review mistakes'=>['practice.history',['mistakes'=>1]],'Debugging lab'=>['python.toolkit']] as $label=>$link)
        <a class="text-link" href="{{ route(...$link) }}" wire:navigate>{{ $label }}</a>
    @endforeach
</nav>
