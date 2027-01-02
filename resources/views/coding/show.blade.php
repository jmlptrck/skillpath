<x-layouts::app :title="$exercise['title']">
    @php
        $help=$exercise['help']??($config['task']==='guided'?([
            'students'=>'model-many','digos'=>'py-missing-audit','orders'=>'py-join-keys',
            'monthly'=>'py-eda-trends','unusual'=>'py-iqr-screen','churn'=>'py-churn-logit','segments'=>'py-segment-features'
        ][$config['ref']]??null):null);
    @endphp
    @if($help && !$config['exam'])<x-study-help :slug="$help" :task="$config['task']"/>@endif
    <div data-coding inert aria-busy="true" data-config="{{ json_encode($config, JSON_THROW_ON_ERROR) }}" class="studio min-w-0">
        @csrf
        <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="eyebrow">Coding playground · {{ $config['language'] }} · {{ $config['version'] }}</p>
                <h2 class="heading mt-1">{{ $config['title'] }}</h2>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <a class="text-link" href="{{ route('coding.history') }}" wire:navigate>History</a>
                <span role="status" data-status>{{ $config['expired']?'Time expired':($closed?'Submitted':'Opening editor…') }}</span>
                <button class="action" data-expand aria-pressed="false">Expand</button>
            </div>
        </header>
        @if($visit && !$config['exam'])
            <details class="mb-3 text-sm">
                <summary class="cursor-pointer text-link">Practice level · {{ App\Coding\Independence::LEVELS[$config['task']] }}</summary>
                <nav class="mt-2 flex flex-wrap gap-3">
                    @foreach(App\Coding\Independence::LEVELS as $level=>$name)
                        <a class="text-link" href="{{route('coding.show',['kind'=>$config['kind'],'ref'=>$config['ref'],'task'=>$level])}}">{{ $loop->iteration }} · {{ $name }}</a>
                    @endforeach
                    <a class="text-link" href="{{route('coding.independence')}}">Independence progress</a>
                </nav>
                <p>Each level saves its own draft. Level 1 opens the full solution. Use a fresh case to test independence.</p>
            </details>
        @endif
        @if($config['kind']==='drill')
            <div class="mb-4 flex flex-wrap items-center gap-3 text-sm">
                @if($config['exam'] && !$closed)
                    <strong>Exam · <span role="timer" data-clock></span></strong>
                    <p>Submit before the deadline. Only the last saved draft survives timeout. No hints or checks during the exam.</p>
                @else
                    @foreach(['guided','independent'] as $mode)
                        <a class="{{ $config['task']===$mode?'primary':'action' }}" href="{{route('coding.show',['kind'=>'drill','ref'=>$config['ref'],'task'=>$mode])}}" wire:navigate>{{ ucfirst($mode) }}</a>
                    @endforeach
                    @unless($config['exam'])
                        <form method="POST" action="{{route('coding.exam',['ref'=>$config['ref']])}}">
                            @csrf
                            <button class="action">Start or resume 30-minute exam</button>
                        </form>
                    @endunless
                    @if($config['expired'])<p>Time expired. Your last saved draft is read only. Start a fresh retry when ready.</p>@endif
                    @if($config['task']==='independent')<p>Optional hints are counted separately on this attempt.</p>@endif
                @endif
            </div>
        @endif
        <details class="mb-3 text-sm"><summary class="font-semibold">Choose another exercise</summary>
            <nav class="flex flex-wrap gap-3 py-2">
                <a class="text-link" href="{{ route('coding.show',['kind'=>'project','ref'=>'students','task'=>'guided']) }}" wire:navigate>Laravel · Student directory</a>
                @foreach(['digos'=>'Digos sales','orders'=>'Customer orders','monthly'=>'Monthly performance','segments'=>'Segmentation','churn'=>'Churn','unusual'=>'Unusual transactions'] as $slug=>$label)
                    <a class="text-link" href="{{ route('coding.show',['kind'=>'drill','ref'=>$slug,'task'=>'guided']) }}" wire:navigate>{{ $label }}</a>
                @endforeach
            </nav>
        </details>
        <div class="studio-nav mb-3 flex flex-wrap gap-2">
            @foreach(['brief'=>'Brief','editor'=>'Editor','results'=>'Results'] as $id=>$label)
                <button class="action" data-tab="{{ $id }}">{{ $label }}</button>
            @endforeach
        </div>
        <div class="studio-grid rounded-xl border border-slate-200 bg-white dark:border-white/15 dark:bg-[#181a29]">
            <aside class="min-w-0 space-y-4 p-4 text-sm leading-relaxed" data-panel="brief">
                <h3 class="font-bold">Your task</h3>
                <p>{{ $config['problem'] }}</p>
                <p>{{ $config['expected'] }}</p>
                @unless(isset($config['mode']))
                    <p class="muted text-xs">Compare numeric measures within 0.005 and preserve exact IDs. Each automatic check has equal weight. Notes and implementation require separate review.</p>
                @endunless
                @isset($config['files'])
                    <h3 class="font-bold">Project files</h3>
                    <div class="studio-tools grid justify-items-start">
                        @foreach($config['files'] as $file)
                            <button data-tree="{{ $file }}">{{ $file }}</button>
                        @endforeach
                    </div>
                @endisset
                @isset($config['back'])
                    <a href="{{ $config['back'] }}" class="text-link block">Return to linked activity →</a>
                @endisset
                @isset($config['dataset'])
                    @include('practice.table',['rows'=>$config['preview'],'headers'=>$config['fields'],'caption'=>'Sample · 6 of '.$config['count'].' rows'])
                    <a class="text-link" href="{{ $config['dataset'] }}">Download learner ZIP</a>
                @endisset
                @if(isset($config['raw']))
                    <details open><summary class="font-semibold">Original data · read only</summary>
                        <div data-raw></div>
                        <button class="text-link" data-file="raw">Download CSV</button>
                    </details>
                    @isset($config['dictionary'])
                    <details><summary class="font-semibold">Column dictionary</summary>
                        @foreach($config['dictionary'] as $field=>$meaning)
                            <p class="mt-2"><strong>{{ $field }}</strong> · {{ $meaning }}</p>
                        @endforeach
                    </details>
                    @endisset
                @endif
                <ol class="list-decimal space-y-2 pl-5" data-hints></ol>
                @if(!$closed && $config['available'])<button data-act="hint" class="text-link">Reveal hint</button>@endif
                <div class="border-t border-slate-200 pt-3 dark:border-white/15">
                    <p class="font-bold">Run locally</p>
                    <p>In-app execution is disabled because no isolated runner has been verified.</p>
                    @if(isset($config['files']))
                        <p>From the SkillPath root in PowerShell, set the path below. Extract a ZIP into a new folder outside SkillPath, change into that folder, then run the checks. Only run trusted local work. Tests use SQLite in memory.</p>
                        <pre class="overflow-auto py-2 text-xs">$env:SKILLPATH_PRACTICE = (Resolve-Path .\resources\courses\laravel\setups\practice.php).Path
# Change to the extracted folder
php -l StudentController.php
php verify.php</pre>
                    @elseif($config['language']!=='python')
                        <p>Download your file to a separate practice folder. Use the setup and checks in the linked lesson. Keep practice files outside SkillPath.</p>
                    @else
                    <p>Use Python 3.12, Pandas 2.3.3, NumPy 2.3.5 and Matplotlib 3.10.8.</p>
                    <p class="mt-2">Download the notebook. In a separate folder, open it in Jupyter, edit the analysis and use Run All. @unless(isset($config['mode']))Upload result.json from that folder.@endunless Only run code you trust.</p>
                    @endif
                </div>
            </aside>
            <div class="studio-grip" role="separator" tabindex="0" aria-label="Resize brief" aria-orientation="vertical" aria-valuemin="23" aria-valuemax="55" aria-valuenow="34"></div>
            <main class="min-w-0" data-panel="editor">
                <div class="studio-tools flex flex-wrap items-center gap-2 border-b border-slate-200 p-2 dark:border-white/15">
                    <button data-copy>Copy</button>
                    @isset($config['files'])
                        <button data-bundle="starter">Starter ZIP</button>
                        <button data-bundle="edited">Project ZIP</button>
                    @endisset
                    <button data-file="script">Download source</button>
                    @if($config['language']==='python')<button data-file="notebook">Notebook .ipynb</button>@endif
                    <label class="ml-auto">Size <select class="rounded bg-transparent p-1" data-size>
                        @foreach([13,15,17,19,22] as $size)<option @selected($size===15)>{{ $size }}</option>@endforeach
                    </select></label>
                    @unless($closed)<button data-reset>Reset</button>@endunless
                </div>
                <div data-editor></div>
                <div class="space-y-2 p-3 text-sm">
                    <label class="block font-semibold">Scratch area · explain your decision
                        <textarea data-notes rows="2" class="field mt-1 w-full" maxlength="4000" @readonly($closed)>{{ $config['notes'] }}</textarea>
                    </label>
                    @unless($closed)
                        <div class="flex flex-wrap items-center gap-2">
                            <button class="action" data-act="save">Save draft</button>
                            @isset($config['files'])<button class="primary" data-act="submit">Submit local report</button>@endisset
                            @unless(isset($config['mode']))
                            <label class="block min-w-0 flex-1 basis-52">Upload result.json<input type="file" data-upload accept=".json" class="block w-full"></label>
                            @endunless
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @unless(isset($config['mode']))
                            @unless($config['exam'])<button class="primary" data-act="check">Check Results</button>@endunless
                            <button class="action" data-act="submit">Submit for review</button>
                            @endunless
                        </div>
                    @else
                        <button class="action" data-act="retry">Start fresh retry</button>
                    @endunless
                </div>
            </main>
            <section class="min-w-0 border-t border-slate-200 p-3 text-sm dark:border-white/15" data-panel="results">
                <div class="studio-tools mb-3 flex flex-wrap items-center gap-2">
                    @foreach(['Output','DataFrame','Charts','Checks'] as $label)
                        <button data-result="{{ $label }}">{{ $label }}</button>
                    @endforeach
                </div>
                @if($config['language']==='python')
                <label class="mb-3 block">Preview local .ipynb output and PNG charts · up to 4 MB, stays in this browser
                    <input type="file" accept=".ipynb" class="block w-full" data-log>
                </label>
                @else
                    <label class="block mb-3">Paste local output or errors for self-review<textarea data-terminal class="field block w-full font-mono"></textarea></label>
                @endif
                <section data-pane="Output"><pre data-console class="max-h-72 overflow-auto whitespace-pre-wrap wrap-anywhere">No local result loaded.</pre></section>
                <section data-pane="DataFrame" hidden>No table loaded.</section>
                <section data-pane="Charts" hidden>No chart loaded.</section>
                <section data-pane="Checks" hidden>{{ isset($config['files'])?'Self-reported only. Local CLI tests are not verified by SkillPath.':'No checks yet.' }}</section>
                <p class="muted mt-3 text-xs">Checks compare submitted evidence. They cannot verify execution or award quiz credit.</p>
                @if($config['kind']==='drill' && $latest?->submitted)
                    <a class="text-link mt-3 block" href="{{ route('coding.evidence',['check'=>$latest]) }}" wire:navigate>{{ $latest->review?->score !== null ? 'Read reviewer feedback' : 'Self-assess or request review' }} →</a>
                @endif
                @if($closed && !$config['expired'])
                    <h3 class="mt-4 font-bold">Review · reference solution</h3>
                    <pre class="my-2 overflow-auto rounded-lg bg-slate-900 p-3 text-slate-100">{{ $exercise['solution'] }}</pre>
                    <p>{{ $exercise['why'] }}</p>
                @endif
            </section>
        </div>
        <p role="alert" class="mt-3 text-sm font-semibold text-rose-700 dark:text-rose-300" data-error></p>
        <x-study-tracker :visit="$closed?null:$visit?->id" />
    </div>
</x-layouts::app>
