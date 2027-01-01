<x-layouts::app :title="$item['title']">
    <div class="mx-auto max-w-4xl space-y-5">
        <a class="text-link" href="{{route('projects.index')}}" wire:navigate>← Capstone projects</a>
        <header class="space-y-2">
            <p class="eyebrow">{{ $item['track'] }} · {{ count($steps) }}/8 milestones recorded</p>
            <h2 class="heading">{{ $item['title'] }}</h2>
            <p>{{ $item['scenario'] }}</p>
        </header>
        <section class="card space-y-3 text-sm">
            <h3 class="font-bold">Build and deliver</h3>
            <p>{{ $item['requirements'] }}</p>
            @if(isset($item['roles']))
                <p><strong>Roles</strong> · {{ $item['roles'] }}</p>
                <p><strong>Pages</strong> · {{ $item['pages'] }}</p>
                <p><strong>Suggested ERD</strong> · Each arrow points from one parent to many records.</p>
                <p class="rounded-lg bg-indigo-500/10 p-3 font-mono">{{ $item['erd'] }}</p>
                <p>Require sign-in, enforce role and record access on the server, validate every write and measure list-page query counts with 1,000 fictional rows. Test a failed transaction and verify rollback.</p>
            @endif
            <p><strong>Acceptance checklist</strong> · {{ $item['test'] }}</p>
            <p><strong>Stretch goal</strong> · {{ $item['stretch'] }}</p>
            @if($item['track']==='Python')
                <a class="primary" href="{{route('projects.file',['project'=>$project,'asset'=>'starter'])}}">Download starter ZIP</a>
                <p>Extract locally. Open starter.ipynb beside both CSVs and dictionary.md. Use the course Python environment.</p>
            @elseif($project==='sales')
                <a class="primary" href="{{route('projects.file',['project'=>$project,'asset'=>'starter'])}}">Download schema, fixture and project guide</a>
                <p>Start with a products table using a unique SKU, integer stock and integer cost and price in centavos. Snapshot unit cost and discounted price on each order line. Use unique import keys. Authorize and lock adjustments. Return only previously sold units. Post the ledger and payment reversal in one transaction.</p>
                <p>Send a dated JSON snapshot to a fixed local analysis script. Check uniqueness and signed quantities, aggregate orders before RFM and exclude IDs from scaling. Flag unusual orders for review. Use a chronological demand holdout. Test that a failed report never replaces the last good one. Show absent expenses as unavailable and zero-revenue margin as undefined.</p>
            @endif
        </section>
        <h3 class="text-lg font-bold">Milestones and evaluation rubric</h3>
        <p class="muted text-sm">Self-assessment only. Award each stage its weight for tested evidence, half for incomplete evidence and zero if absent. Saving notes records progress without awarding a grade or XP.</p>
        @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
        @error('evidence')<p role="alert">{{ $message }}</p>@enderror
        @foreach($stages as $title=>$instruction)
            @php($number=$loop->iteration)
            <details class="card text-sm" @if($number===collect(range(1,8))->diff($steps->keys())->first()) open @endif>
                <summary class="cursor-pointer font-bold">{{ $number }}. {{ $title }} · {{ $rubric[$number-1] }} pts {{ isset($steps[$number])?'· Recorded':'' }}</summary>
                <p class="my-3">{{ $instruction }}</p>
                <form method="post" action="{{route('projects.step',['project'=>$project,'stage'=>$number])}}">
                    @csrf
                    <label>Evidence and decisions · minimum 20 characters
                        <textarea class="field my-2 block w-full" rows="3" required minlength="20" maxlength="3000" name="evidence">{{ $steps[$number]??'' }}</textarea>
                    </label>
                    <button class="action">Save milestone {{ $number }}</button>
                </form>
            </details>
        @endforeach
        @if($project!=='practical')
            <section class="card space-y-3 text-sm">
                @if(!$steps->count())
                    <p>Record your first milestone to unlock reference materials. Try the business problem independently before comparing.</p>
                @else
                    <details>
                        <summary class="cursor-pointer font-bold">Reveal reference {{ $item['track']==='Python'?'notebook and report':'for the core workflow' }}</summary>
                        <p class="my-3">{{ $item['why']??'Extract the reference in a different directory. Compare your cleaned CSV, report and approach with the executed notebook. Explain any differences before changing your solution.' }}</p>
                        <a class="text-link" href="{{route('projects.file',['project'=>$project,'asset'=>'reference'])}}">Download {{ $item['track']==='Python'?'reference ZIP':'PHP example' }}</a>
                        @if($project==='students')
                            <a class="text-link block my-3" href="{{route('projects.file',['project'=>$project,'asset'=>'bundle'])}}">Download the student information web app</a>
                            <p>Extract the web app into a new exercise folder and follow README.md. Use fictional accounts. Compare two subject registrations for the same student with the term headcount. Sign in as a second student and verify that their roster excludes the first student.</p>
                            <p>The commands below are for the smaller command-line example.</p>
                        @elseif($project==='inventory')
                            <a class="text-link block my-3" href="{{route('projects.file',['project'=>$project,'asset'=>'bundle'])}}">Download the inventory web app</a>
                            <p>Follow the extracted README.md in a fresh directory. Receive twelve units, issue nine, then try to issue four. Check the original movement history and reconcile the valuation CSV before continuing. The separate command below runs the smaller example.</p>
                        @elseif($project==='complaints')
                            <a class="text-link block my-3" href="{{route('projects.file',['project'=>$project,'asset'=>'bundle'])}}">Download the fictional complaint desk</a>
                            <p>Follow README.md in a new folder. Use invented parties and plain text. Verify that only the assigned officer, originating clerk and manager can retrieve an exhibit. Compare the archived case to the anonymous counts.</p>
                        @elseif($project==='shop')
                            <a class="text-link block my-3" href="{{route('projects.file',['project'=>$project,'asset'=>'bundle'])}}">Download the simulated checkout web app</a>
                            <p>Extract the ZIP and follow README.md. Compare the invoice before and after a price change. Confirm that retrying checkout cannot deduct inventory twice. Use fictional accounts and simulated payments only.</p>
                        @elseif($project==='filament')
                            <a class="text-link block my-3" href="{{route('projects.file',['project'=>$project,'asset'=>'bundle'])}}">Download the Filament 5 distributor panel</a>
                            <p>Use the separate Filament dependencies described in SkillPath’s README. Extract this ZIP into a new private folder and follow its README.md. Check that a buyer cannot open the Users page or export receipts. Compare the administrator’s receipt chart with the quantities in the CSV.</p>
                        @endif
                        @if($project==='sales')
                            <a class="text-link block my-3" href="{{route('projects.file',['project'=>$project,'asset'=>'bundle'])}}">Download the sales desk and reporting examples</a>
                            <p>Start with <code>desk/README.md</code> in a new folder. Create an employee, record the discounted sale and refund, then analyze the exported snapshot locally. Check the updated ranking against retained units before comparing your result with the separate examples below.</p>
                            <p>For the full round trip, extract the ZIP in a fresh directory. After the pipeline below run <code>php display.php</code>. Open validated.html to compare the Laravel report against the Python dashboard. A discrepancy in the normalized ledger blocks publication.</p>
                            <p>Then compare 26 complete weeks with the latest 28 days. Check repeat purchases, low stock, an unusual ticket and the forecast errors. Open history.html after these two commands.</p>
                            <pre class="my-3 overflow-auto rounded-lg bg-slate-900 p-3 text-white">php history.php | python -B history.py
php history.php view</pre>
                            <a class="text-link ml-3" href="{{route('projects.file',['project'=>$project,'asset'=>'python'])}}">Download reconcile.py</a>
                        @endif
                        @if($item['track']!=='Python')
                            <p class="mt-3">This isolated example demonstrates the central business rule. Build the surrounding application yourself. Set the following paths from the SkillPath root. Change to a new folder containing the download before running the last command.</p>
                            <pre class="my-3 overflow-auto rounded-lg bg-slate-900 p-3 text-white">$env:SKILLPATH_PRACTICE=(Resolve-Path resources/courses/laravel/setups/practice.php).Path
@if($project==='filament')$env:SKILLPATH_FILAMENT_AUTOLOAD=(Resolve-Path storage/app/filament-check/vendor/autoload.php).Path
@endif# Change to the exercise folder first
php {{ $project }}.php{{ $project==='sales'?' | python reconcile.py':'' }}</pre>
                            @if($project==='sales')<p>Open dashboard.html in that folder. Switch snapshots and compare report.json. The discounted unit price is ₱90. Keeping two units yields ₱180 net, ₱120 cost, ₱60 gross profit, a 33.33% margin and eight units left.</p>@endif
                        @endif
                    </details>
                @endif
            </section>
        @endif
    </div>
</x-layouts::app>
