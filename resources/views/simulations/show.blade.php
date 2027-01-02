<x-layouts::app :title="$case['title']">
    @php
        $bundle=fn($pack)=>route('simulations.bundle',compact('pack')+['assignment'=>$assignment]);
        $fields=App\Practice\BusinessCases::WRITING;
    @endphp
    <div class="mx-auto max-w-4xl space-y-4 wrap-anywhere">
        <a class="text-link" href="{{route('simulations.index')}}">← All assignments</a>
        <section class="card space-y-3">
            <p class="eyebrow">{{ $assignment }} · {{ $case['company'] }} · Fictional client</p>
            <h2 class="heading">{{ $case['title'] }}</h2>
            <p class="text-lg">{{ $case['request'] }}</p>
            <p>The operations director needs a decision for six Philippine locations. Which locations and periods support your conclusion? How could a different assumption change your advice?</p>
            <a class="primary" href="{{ $bundle('assignment') }}">Download client files</a>
            <p class="muted text-sm">Extract the ZIP before opening starter.ipynb. The two CSV files and Excel sheets contain the same records. Choose one format. Preserve the originals.</p>
            <x-study-tracker/>
        </section>
        <section class="card space-y-3">
            <h3 class="font-bold">Ask the stakeholder</h3>
            <details><summary class="cursor-pointer text-link">What does one row represent and which policy applies?</summary><p>{{ $case['policy'] }}</p></details>
            <details><summary class="cursor-pointer text-link">Which periods, units and result matter most?</summary>
                <p>Compare January–June with July–December 2025 using {{ $case['metric'] }}. Report percentages on a 0 to 100 scale. Currency is Philippine pesos. Compare the entire operation before interpreting site differences.</p>
            </details>
            <details><summary class="cursor-pointer text-link">Which source should I trust when records disagree?</summary>
                <p>Use sites.csv for canonical city names. Padded and lower-case location codes refer to the same sites. The export process replayed identical event IDs. Keep one complete copy after confirming equality. Missing memo text is permitted. Dropping blank memos would exclude real activity.</p>
            </details>
        </section>
        @if($answers)
            <section class="card space-y-4">
                <h3 class="font-bold">Submission history</h3>
                @foreach($attempts as $attempt)
                    <details @if($loop->first) open @endif>
                        <summary class="cursor-pointer font-semibold">{{ $attempt->created_at->timezone('Asia/Manila')->format('M j, Y · H:i') }} · {{ count(array_filter($attempt->checks)) }}/{{ count($attempt->checks) }} automatic checks matched</summary>
                        @foreach($attempt->checks as $label=>$yes)<p class="mt-1">{{ $yes?'✓ Matched':'Review' }} · {{ $label }}</p>@endforeach
                        <p class="mt-2">Your H1 and H2 values · {{ $attempt->responses['first'] }} and {{ $attempt->responses['second'] }}</p>
                        <details class="my-3"><summary class="cursor-pointer text-link">Read your report</summary>
                            @foreach($fields as $key=>$question)<h4 class="mt-2 font-bold">{{ $question }}</h4><p class="whitespace-pre-wrap">{{ $attempt->responses[$key] }}</p>@endforeach
                        </details>
                        <div class="flex flex-wrap gap-3">
                            @foreach(App\Practice\BusinessCases::ASSETS as $asset=>$name)
                                <a class="text-link" href="{{route('simulations.file',['submission'=>$attempt,'asset'=>$asset])}}">{{ $name }}</a>
                            @endforeach
                        </div>
                    </details>
                @endforeach
                {{ $attempts->links() }}
                <details>
                    <summary class="cursor-pointer font-bold">Reference findings and alternatives</summary>
                    <p class="my-2">{{ $answers['finding'] }} {{ $answers['action'] }}</p>
                    <p class="mb-3">{{ $answers['alternative'] }}</p>
                    <a class="text-link" href="{{ $bundle('reference') }}">Download reference notebook, sources and example report</a>
                </details>
                <p class="muted text-sm">Each attempt retains its original checks. Review derived columns, reasoning, chart, notebook and recommendations yourself using the criteria below. Uploaded code is never run here.</p>
            </section>
        @endif
        <form action="{{route('simulations.submit',compact('assignment'))}}" class="card space-y-4" method="post" enctype="multipart/form-data">
            @csrf
            <h3 class="font-bold">{{ $answers?'Submit another analysis':'Submit your analysis' }}</h3>
            <p>Decide which sources, features, calculations and chart best answer the request. A defensible report reconciles both periods, justifies corrections, labels units and denominators, distinguishes evidence from assumptions and recommends a measurable action.</p>
            <p>Use only these fictional records. Include one row per distinct event with event_id, day (YYYY-MM-DD), site_id and city. Keep the original measurement and category columns for reconciliation. Memo is optional. Add separate columns for new calculations and recoded values.</p>
            @foreach(['table'=>['Cleaned dataset · CSV up to 1 MB','.csv'],'code'=>['Analysis notebook · up to 2 MB','.ipynb'],'chart'=>['Labeled visualization · PNG up to 2 MB','.png']] as $key=>[$label,$accept])
                <label class="block">{{ $label }}<input type="file" class="field mt-1 block w-full" name="{{ $key }}" accept="{{ $accept }}" required></label>
            @endforeach
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach(['first'=>'H1','second'=>'H2'] as $key=>$period)
                    <label>{{ $period }} · {{ $case['metric'] }}<input class="field mt-1 block w-full" type="number" step="any" name="{{ $key }}" value="{{ old($key) }}" required></label>
                @endforeach
            </div>
            @foreach($fields as $key=>$question)
                <label class="block">{{ $question }}<textarea rows="3" class="field mt-1 block w-full" minlength="20" maxlength="4000" name="{{ $key }}" required>{{ old($key) }}</textarea></label>
            @endforeach
            <button class="primary">Submit case for checks</button>
        </form>
    </div>
</x-layouts::app>
