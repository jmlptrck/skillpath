<x-layouts::app title="Generated dataset">
    @include('practice.nav')
    @php($fileUrl=fn($file)=>route('practice.generated',['run'=>$run,'file'=>$file]))
    <div class="space-y-5 wrap-anywhere">
        <section class="card space-y-4">
            <p class="eyebrow">{{ $run->difficulty }} · Seed {{ $run->seed }} · {{ $run->version }}</p>
            <h2 class="heading">{{ $run->title }}</h2>
            <p>{{ $brief['scenario'] }}</p>
            <p class="muted text-sm">{{ count($brief['dictionary']) }} columns · {{ count($config['rates']) }} issue types · Independent self-review</p>
            @unless($run->submitted_at)<x-study-tracker :practice="$run->id" />@endunless
            @include('practice.table',['caption'=>'First six events','headers'=>array_keys($brief['dictionary']),'rows'=>$brief['preview']])
            <details><summary class="font-bold cursor-pointer">Data dictionary</summary>
                @foreach($brief['dictionary'] as $key=>$description)<p class="my-2 text-sm"><strong>{{ $key }}</strong> · {{ $description }}</p>@endforeach
            </details>
            <div class="flex flex-wrap gap-2">
                <a class="primary" href="{{ $fileUrl('learner.zip') }}">Download learner ZIP</a>
                <a class="action" href="{{route('practice.clean',['run'=>$run])}}">Cleaning simulator</a>
                <form method="post" action="{{ route('practice.regenerate',['run'=>$run]) }}">@csrf<button class="action">Regenerate with a new seed</button></form>
                <a class="action" href="{{ route('practice.generator') }}" wire:navigate>New configuration</a>
            </div>
            <p class="muted text-sm">Run the notebook beside both CSV files. Large Excel downloads may take a minute.</p>
            @foreach(['raw_dataset.csv','raw_dataset.xlsx','accounts.csv','starter_notebook.ipynb'] as $name)
                <a class="text-link mr-3 inline-block" href="{{ $fileUrl($name) }}">{{ $name }}</a>
            @endforeach
        </section>
        <section class="card space-y-4">
            <h2 class="heading">Your investigation</h2>
            <ol class="ml-5 list-decimal space-y-2">@foreach($brief['tasks'] as $task)<li>{{ $task }}</li>@endforeach</ol>
            @if($run->submitted_at)
                <p>{{ $run->draft['findings'] }}</p>
                <p>The reference contains the original clean ledger, a zero-based issue log and control totals. A duplicate can replace an entire event. Identify missing evidence before trying to reconstruct it.</p>
                <a class="primary" href="{{ $fileUrl('reference.zip') }}">Download clean reference and issue log</a>
            @else
                <form method="post" action="{{ route('practice.review',['run'=>$run]) }}" class="space-y-3">
                    @csrf
                    <label class="block">Record your findings and recommendation<textarea class="field mt-2 block w-full" name="findings" minlength="20" maxlength="4000" required>{{ old('findings') }}</textarea></label>
                    <p class="muted text-sm">Submitting locks your note and reveals the source controls. This exercise has no automatic score or XP.</p>
                    <button class="primary">Submit for self-review</button>
                </form>
            @endif
        </section>
    </div>
</x-layouts::app>
