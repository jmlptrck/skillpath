<x-layouts::app :title="$run->activity.' · '.$run->title">
    @include('practice.nav')
    @php($submitted=$run->submitted_at!==null)
    @php($download=fn($file)=>route('practice.download',['run'=>$run,'file'=>$file]))
    <div class="space-y-5 wrap-anywhere">
        <section class="card space-y-3">
            <p class="eyebrow">{{ $run->difficulty }} · {{ $run->topic }} · {{ $run->mode }} · {{ $brief['minutes'] }} min</p>
            <h2 class="heading">{{ $run->title }}</h2>
            @if($submitted || $run->mode==='guided')
                <x-study-help :slug="$brief['lesson']"/>
            @endif
            <a class="text-link" href="{{ route('coding.show',['kind'=>'practice','ref'=>$run->id,'task'=>'work']) }}" target="_blank" rel="noopener">Open in Playground ↗</a>
            <p>{{ $brief['scenario'] }}</p>
            <p class="font-semibold">{{ $brief['objective'] }}</p>
            <p class="muted text-sm">Before you begin · {{ $brief['prerequisite'] }}</p>
            <p class="muted text-sm">Python 3.12 · Pandas 2.3.3 · openpyxl 3.1.5 @if($brief['chart']??false) · Matplotlib 3.10.8 @endif · {{ $run->version }} · seed {{ $run->seed }}</p>
            @unless($submitted) <x-study-tracker :practice="$run->id" /> @endunless
        </section>
        @if($submitted)
            <section class="card space-y-4">
                <h2 class="heading">Verified score · {{ $run->score }}/100 · {{ $run->feedback['level'] }}</h2>
                <x-meter label="Verified points" :max="100" :value="$run->score" />
                @if(($run->feedback['uncapped']??0)>$run->score)
                    <p>You earned {{ $run->feedback['uncapped'] }} points before the 79-point cap. Resolve the failed table checks to reach mastery.</p>
                @endif
                @if(!empty($run->feedback['discrepancies']))
                    <h3 class="font-bold">First mismatched values</h3>
                    <ul class="list-disc space-y-2 pl-5">
                        @foreach($run->feedback['discrepancies'] as $mismatch)<li>{{ $mismatch }}</li>@endforeach
                    </ul>
                @endif
                <p>{{ $run->passed()?'Mastered. The first pass earns 50 XP.':'Reach 80 to master this activity.' }} No points pending. Code quality, interpretation and recommendations are for self-review and carry no points here.</p>
                @foreach($run->feedback['checks'] as $i=>$check)
                    <div class="border-t border-slate-200 pt-3 dark:border-white/10">
                        <p class="font-semibold">{{ $check['correct']?'Correct':'Review' }} · {{ $check['correct']?$check['points']:0 }}/{{ $check['points'] }} · {{ $check['label'] }}</p>
                        @isset($brief['answers'][$i])<p>Your answer · {{ $run->draft['answers'][$i] }} · Expected {{ $brief['answers'][$i] }}</p>@endisset
                        <p class="muted text-sm">{{ $check['advice'] }}</p>
                    </div>
                @endforeach
                <p>Your interpretation · {{ $run->draft['decision']??'Not provided' }}</p>
                <p>Your recommendation · {{ $run->draft['recommendation']??'Not provided' }}</p>
                @foreach(array_keys($run->files) as $file)<a class="text-link mr-3" href="{{ $download($file) }}">Your {{ $file }}</a>@endforeach
                <p class="font-semibold">{{ $brief['interpretation'] }}</p>
                @if($brief['chart']??false)
                    <figure>
                        <img class="mx-auto max-w-full rounded-xl" src="{{ $download('chart.png') }}" alt="{{ $brief['interpretation'] }}">
                        <figcaption class="muted mt-2 text-sm">Compare your labels, units and plotted values against this reference. The chart is for self-review.</figcaption>
                    </figure>
                @endif
                <div class="flex flex-wrap gap-3">
                    @include('practice.start',['id'=>$run->activity,'mode'=>$run->mode,'label'=>'Retry activity'])
                    <a class="action" href="{{ $download('reference.zip') }}">Reference ZIP</a>
                    <a class="action" href="{{ $download('reference_solution.ipynb') }}">Reference notebook</a>
                    <a class="action" href="{{ $download('cleaned_dataset.csv') }}">Reference dataset</a>
                </div>
            </section>
        @endif
        <section class="card space-y-4">
            <h2 class="heading">Source data · {{ $brief['count'] }} rows × {{ count($brief['dictionary']) }} columns</h2>
            <p>{{ $brief['description'] }}</p>
            @include('practice.table',['rows'=>$brief['preview'],'headers'=>array_keys($brief['dictionary']),'caption'=>'First six events'])
            <details><summary class="cursor-pointer font-semibold">Data dictionary</summary>
                @foreach($brief['dictionary'] as $key=>$meaning)<p class="mt-2 text-sm"><strong>{{ $key }}</strong> · {{ $meaning }}</p>@endforeach
            </details>
            <a class="primary" href="{{ $download('learner.zip') }}">Download learner ZIP</a>
            <p class="muted text-sm">Extract the ZIP and open the starter notebook in Jupyter. Save your work separately from the raw files.</p>
            <details><summary class="cursor-pointer font-semibold">Individual downloads</summary>
                @foreach(['raw_dataset.csv','raw_dataset.xlsx','data_dictionary.xlsx','starter_notebook.ipynb','instructions.md','requirements.txt'] as $file)
                    <a class="text-link mt-2 block" href="{{ $download($file) }}">{{ $file }}</a>
                @endforeach
            </details>
        </section>
        @if($run->mode==='guided' && !$submitted)
            <section class="card space-y-2"><h2 class="heading">Try a small sample</h2><p>{{ $brief['example'] }}</p></section>
        @endif
        <section class="card space-y-4">
            <h2 class="heading">{{ $submitted?'Solution walkthrough':'Requirements and submission' }}</h2>
            <p>Table checks cover required fields, keys, values and any specified order. A failed table check caps the score at 79. Numeric answers and measurements allow a difference of 0.005. Preserve exact identifier text.</p>
            @if($brief['strict']??false)<p>Remove any extra fields before release.</p>@endif
            <p>Submit {{ $brief['export'] }} and the {{ count($brief['tasks']) }} checks below. Enter text exactly as requested and plain numbers without currency symbols or thousands separators. The answers share 60 points equally. The table contributes 10 points each for fields, unique keys, source values and {{ $brief['target'] }}.</p>
            @if($submitted)
                @include('practice.table',['rows'=>$brief['after'],'headers'=>$brief['output_columns']??[...array_keys($brief['dictionary']),$brief['target']],'caption'=>'Reference export · first six events'])
                <p>Start with <code>import pandas as pd</code> to load Pandas. Run the steps in order.</p>
            @endif
            @isset($brief['decision_prompt'])
                <p class="font-semibold">Provide an interpretation and recommendation. Attach your own Python script or notebook for later review.</p>
                <p>{{ $brief['decision_prompt'] }}</p>
            @endisset
            @foreach($brief['tasks'] as $i=>$task)
                <article id="task-{{ $i }}" class="scroll-mt-24 space-y-3 border-t border-slate-200 py-3 dark:border-white/10">
                    <h3 class="font-semibold">{{ $loop->iteration }}. {{ $task['question'] }}</h3>
                    @if($submitted)
                        <details><summary class="text-link cursor-pointer">Reveal complete solution</summary>
                            <p class="mt-3">{{ $task['why'] }} · {{ $task['function'] }}</p>
                            <pre class="my-3 overflow-auto rounded-xl bg-slate-900 p-4 text-sm text-slate-100"><code>{{ $task['code'] }}</code></pre>
                            @foreach($task['explanation'] as $line)<p class="my-2 text-sm">Line {{ $loop->iteration }} · {{ $line }}</p>@endforeach
                            <p>Output · {{ $brief['answers'][$i] }}</p>
                            @php($frame = $task['frame'])
                            @include('practice.table', ['rows'=>$frame['rows'],'headers'=>$frame['columns'],'types'=>$frame['types'],'indexes'=>$frame['indexes'],'caption'=>($run->activity==='B02' && $i===0?'Source worksheet':'DataFrame after step '.($i+1)).' · '.$frame['count'].' rows × '.count($frame['columns']).' columns · first '.count($frame['rows']).' shown'])
                            <p>Watch for this · {{ $task['pitfall'] }}</p><p>Alternative · {{ $task['alternative'] }}</p>
                        </details>
                    @else
                        <label class="block text-sm">Answer {{ $loop->iteration }}
                            <input form="submission" class="field mt-1 block w-full" name="answers[]" maxlength="120" value="{{ old('answers.'.$i,$run->draft['answers'][$i]??'') }}" required>
                        </label>
                        @if($run->mode==='guided')
                            @php($level=$run->hints[$i]??0)
                            @if($level>=1)<p class="muted text-sm">{{ $task['why'] }}</p>@endif
                            @if($level>=2)<p>Try {{ $task['function'] }}</p>@endif
                            @if($level>=3)<code>{{ Str::substr($task['code'],0,(int)(mb_strlen($task['code'])*0.6)) }}…</code>
                            @else
                                <button form="submission" class="text-link" type="submit" formnovalidate formaction="{{ route('practice.hint',['run'=>$run,'step'=>$i]) }}">{{ ['Reveal hint 1','Reveal hint 2','Reveal partial code'][$level] }}</button>
                            @endif
                        @endif
                    @endif
                </article>
            @endforeach
            @unless($submitted)
                <form id="submission" class="space-y-4" action="{{ route('practice.submit',['run'=>$run]) }}" method="post" enctype="multipart/form-data" x-data="{busy:false}" @submit="busy=true">
                    @csrf
                    <label class="block">Interpretation · self-review<textarea class="field mt-1 block w-full" name="decision" maxlength="4000" @required($run->difficulty==='Intermediate')>{{ old('decision',$run->draft['decision']??'') }}</textarea></label>
                    <label class="block">Recommendation · self-review<textarea class="field mt-1 block w-full" name="recommendation" maxlength="4000" @required($run->difficulty==='Intermediate')>{{ old('recommendation',$run->draft['recommendation']??'') }}</textarea></label>
                    <label class="block">Exported CSV or single-sheet XLSX · values only, up to 2 MB<input class="field mt-1 block w-full" name="table" type="file" accept=".csv,.xlsx" required></label>
                    <label class="block">{{ $run->difficulty==='Intermediate'?'Required':'Optional' }} code · up to 1 MB<input class="field mt-1 block w-full" name="code" type="file" accept=".py,.ipynb" @required($run->difficulty==='Intermediate')></label>
                    <p class="muted text-sm">Use synthetic data only. Code is stored privately and never run. Drafts and hints save text only. Attach your files last. Submission locks the attempt and opens the reference.</p>
                    <div class="flex flex-wrap gap-3">
                        <button class="action" formnovalidate name="action" value="save">Save draft</button>
                        <button class="primary" name="action" value="grade">Submit for grading</button>
                        <span role="status" x-show="busy" x-cloak>Saving…</span>
                    </div>
                </form>
            @endunless
        </section>
        <section class="card space-y-3">
            <h2 class="heading">Stretch task</h2><p>{{ $brief['challenge'] }}</p>
            <a class="text-link" href="{{ route('lessons.show',['lesson'=>$brief['lesson']]) }}" wire:navigate>Related Python lesson →</a>
            <p>Next skill · {{ $brief['follow'] }}</p>
            @if($nextActivity)<a class="text-link" href="{{ route('practice.browse',['q'=>$nextActivity]) }}" wire:navigate>Practice {{ $nextActivity }} →</a>@endif
        </section>
    </div>
</x-layouts::app>
