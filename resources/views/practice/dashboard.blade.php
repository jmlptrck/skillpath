<x-layouts::app title="Practice dashboard">
    @include('practice.nav')
    <p class="mb-4 text-sm">Digos branch sales · Python tutorial
        <a class="text-link ml-2" href="{{ route('coding.show',['kind'=>'drill','ref'=>'digos','task'=>'guided']) }}" wire:navigate>Open in Playground</a>
    </p>
    <section class="hero p-6 sm:p-9">
        <p class="text-xs font-bold uppercase tracking-widest text-indigo-100">Business analytics · Practice Lab</p>
        <h2 class="mt-3 text-2xl font-extrabold sm:text-3xl">{{ $incomplete->first()?->title ?? $catalog[$recommended]['title'] }}</h2>
        <p class="mt-2 max-w-xl text-indigo-100">{{ $incomplete->isNotEmpty() ? 'Pick up your last open attempt. Your saved work will be ready.' : $catalog[$recommended]['objective'] }}</p>
        <div class="mt-5 flex flex-wrap gap-3">
            @if ($incomplete->isNotEmpty())
                <a class="primary" href="{{ route('practice.show',['run'=>$incomplete->first()]) }}" wire:navigate>Continue practice →</a>
            @else
                @include('practice.start',['id'=>$recommended,'mode'=>'guided','label'=>'Start guided practice →'])
            @endif
            @include('practice.start',['id'=>'random','mode'=>'independent','label'=>'Random challenge'])
            <a class="action" href="{{ route('practice.generator') }}" wire:navigate>Generate dataset</a>
        </div>
    </section>
    <div class="my-5 grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach (['Available'=>count($catalog),'Completed'=>$complete->count(),'Remaining'=>count($remaining),'Completion'=>round(100*$complete->count()/max(1,count($catalog))).'%','Average'=>$graded->count()?round($graded->avg('score'),1).'%':'—','Best'=>$graded->count()?$graded->max('score').'%':'—','Submissions'=>$graded->count(),'Active practice'=>$study['seconds'].' sec','Practice streak'=>$study['current'].' days','Open attempts'=>auth()->user()->practiceRuns()->whereNull('submitted_at')->count(),'Strongest topic'=>$topics->keys()->last()??'—','Weakest topic'=>$topics->count()>1?$topics->keys()->first():'—'] as $label=>$value)
            <div class="card min-w-0 wrap-anywhere"><p class="muted text-xs font-semibold">{{ $label }}</p><p class="mt-2 text-lg font-extrabold">{{ $value }}</p></div>
        @endforeach
    </div>
    <x-meter label="Practice completion" :value="$complete->count()" :max="count($catalog)" />
    <p class="muted my-4 text-sm">Reach 80% to master an activity. Each graded attempt contributes to your average. Active time counts while this tab has focus.</p>
    <section class="card mb-5 space-y-3">
        <h2 class="heading">Practice by topic</h2>
        <div class="flex flex-wrap gap-2">
            @foreach(collect($catalog)->countBy('topic')->sortKeys() as $topic=>$count)
                <a class="action max-w-full whitespace-normal" href="{{ route('practice.browse',['topic'=>$topic]) }}" wire:navigate>{{ $topic }} · {{ $count }}</a>
            @endforeach
        </div>
    </section>
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="card space-y-4">
            <h2 class="heading">Recommended next</h2>
            <p>{{ $recommended }} · {{ $catalog[$recommended]['title'] }}</p>
            <p class="muted text-sm">Start with unfinished work in topics below 80%, then move to the next activity. Once you pass the catalog, revisit your lowest score.</p>
            <a class="text-link" href="{{ route('practice.browse',['q'=>$recommended]) }}" wire:navigate>Choose practice mode →</a>
            @foreach (['In progress'=>$incomplete,'Recently mastered'=>$complete->take(5)] as $label=>$list)
                <h3 class="font-bold">{{ $label }}</h3>
                @forelse ($list as $item)
                    <a class="text-link block" href="{{ route('practice.show',['run'=>$item]) }}" wire:navigate>{{ $item->activity }} · {{ $item->title }} {{ $item->score!==null?$item->score.'%':'' }}</a>
                @empty
                    <p class="muted text-sm">No activities here yet.</p>
                @endforelse
            @endforeach
            <h3 class="font-bold">Performance by difficulty</h3>
            @forelse($difficulty as $name=>$score)
                <p>{{ $name }} · {{ $score }}%</p>
            @empty
                <p class="muted text-sm">Submit an activity to see your averages.</p>
            @endforelse
        </section>
        @foreach ($charts as $title=>$rows)
            <section class="card min-w-0">
                <h2 class="heading">{{ $title }}</h2>
                @if($rows->count())
                    <div class="relative mt-4 h-44"><canvas data-report="{{ $rows->toJson() }}" aria-label="{{ $title }}" role="img"></canvas></div>
                    <details class="mt-3 text-sm"><summary class="cursor-pointer">View values</summary>
                        @foreach($rows as $row)<p>{{ $row['label'] }} · {{ isset($row['minutes'])?$row['minutes'].' min':$row['score'].'%' }}</p>@endforeach
                    </details>
                @else
                    <p class="muted mt-3">Your first result will appear here after submission.</p>
                @endif
            </section>
        @endforeach
    </div>
</x-layouts::app>
