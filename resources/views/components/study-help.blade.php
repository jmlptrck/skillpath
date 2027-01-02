@props(['slug','guide'=>null,'task'=>'guided'])
@php
    $unit=App\Models\Lesson::whereSlug($slug)->where('course',true)->first(['id','title','learning_path_id','position','slug']);
    if($unit){
        $guide??=(new App\Learning\CourseCatalog($unit->learningPath->slug))->lesson($slug);
        $related=App\Models\Lesson::where('learning_path_id',$unit->learning_path_id)->where('course',true)
            ->where('id','!=',$unit->id)->orderByRaw('abs(position - ?)',[$unit->position])->limit(2)->get(['slug','title']);
        $example=$guide['examples'][0];
        $exercise=$guide['tasks'][$task]??$guide['tasks']['guided'];
        $debug=$guide['tasks']['debug'];
    }
@endphp
@if($unit)
<details class="my-4 min-w-0 rounded-xl border border-indigo-400/30 p-4 text-base leading-relaxed wrap-anywhere" data-assistant>
    <summary class="text-link cursor-pointer">Learning Assistant · {{ $unit->title }}</summary>
    <p class="muted my-2 text-sm">Offline course guide. These are prepared explanations and worked examples. Your code stays on this device.</p>
    <div class="space-y-3" x-data="{level:'1'}">
        <label class="block font-semibold">Explain this concept
            <select class="field mt-1 block w-full" x-model="level">
                <option value="1">1 · Explain in simpler terms</option>
                <option value="2">2 · Standard explanation</option>
                <option value="3">3 · Technical details</option>
                <option value="4">4 · Professional application</option>
            </select>
        </label>
        <p x-show="level==='1'">{{ $guide['analogy'] }} {{ $guide['intro'] }}</p>
        <p x-cloak x-show="level==='2'">{{ $guide['terms'] }} {{ $guide['summary'] }}</p>
        <p x-cloak x-show="level==='3'">{{ $guide['syntax'] }} {{ $guide['discussion'] }}</p>
        <p x-cloak x-show="level==='4'">{{ $guide['goal'] }} {{ $guide['decision']??$guide['tip'] }} {{ $guide['tasks']['challenge']['problem'] }}</p>
        <details>
            <summary class="cursor-pointer font-semibold">Explain the example line by line</summary>
            <pre class="my-2 max-h-80 overflow-auto rounded-lg bg-slate-950 p-3 text-sm text-slate-100"><code>{{ $example['code'] }}</code></pre>
            <ol class="list-decimal space-y-1 pl-6">@foreach($example['lines'] as $line)<li>{{ $line }}</li>@endforeach</ol>
            @if($slug==='model-many')
                <h4 class="mt-3 font-semibold">From an ERD to a migration</h4>
                <p>stores.id (1) ← sales.store_id (many). A store can start empty. A sale must point to a store. Create stores first, then run the sales migration.</p>
                <pre class="overflow-auto rounded-lg bg-slate-950 p-3 text-sm text-slate-100"><code>Schema::create('stores', function (Blueprint $table) {
    $table->id();
    $table->string('name');
});
Schema::create('sales', function (Blueprint $table) {
    $table->id();
    $table->foreignId('store_id')->constrained();
    $table->integer('php');
});</code></pre>
                <p>Use Laravel’s Schema facade and Blueprint class in a practice migration. The example uses whole pesos. Keep the model timestamp setting consistent with these tables. Calling sales() builds a query. Reading sales returns the loaded records.</p>
            @elseif($slug==='py-group-summary')
                <p>In groupby("branch", dropna=False), branch is the grouping key. False retains the missing-key bucket. The default drops it, which can hide revenue. In agg, each pair names the source column and the calculation. Sum adds pesos and nunique counts distinct order IDs.</p>
            @endif
        </details>
        <details><summary class="cursor-pointer font-semibold">Show expected output</summary>
            <p class="whitespace-pre-wrap">{{ $example['output'] }}</p>
            <p>{{ $guide['summary'] }}</p>
        </details>
        <details><summary class="cursor-pointer font-semibold">Give another example</summary>
            <pre class="my-2 max-h-80 overflow-auto rounded-lg bg-slate-950 p-3 text-sm text-slate-100"><code>{{ $guide['examples'][1]['code'] }}</code></pre>
            <p class="whitespace-pre-wrap">{{ $guide['examples'][1]['output'] }}</p>
        </details>
        <details><summary class="cursor-pointer font-semibold">Real-world example and why this method fits</summary>
            <p>{{ $guide['intro'] }} {{ $guide['discussion'] }}</p>
            <p>{{ $guide['tip'] }}</p>
        </details>
        @if(!empty($guide['manual']))
            <details><summary class="cursor-pointer font-semibold">Explain the calculation or formula</summary><p>{{ $guide['manual'] }}</p></details>
        @endif
        <details><summary class="cursor-pointer font-semibold">Explain a common error</summary>
            <p>{{ $debug['problem'] }}</p>
            @if($debug['starter'])<pre class="overflow-auto text-sm">{{ $debug['starter'] }}</pre>@endif
            <p>{{ $debug['why'] }}</p>
        </details>
        <details><summary class="cursor-pointer font-semibold">Give me a hint</summary>
            <p>{{ $exercise['problem'] }}</p><p>{{ $exercise['hints'][0] }}</p>
        </details>
        <details><summary class="cursor-pointer font-semibold">Test my understanding</summary>
            <p>{{ $guide['tasks']['first']['problem'] }}</p>
            <details><summary class="cursor-pointer text-link">Check your prediction</summary>{{ $guide['tasks']['first']['expected'] }}</details>
        </details>
        <details><summary class="cursor-pointer font-semibold">Another exercise and related lessons</summary>
            <p>{{ $guide['tasks']['second']['problem'] }}</p>
            <a class="text-link block" href="{{route('lessons.show',['lesson'=>$slug])}}#practice">Open lesson exercises</a>
            @foreach($related as $other)<a class="text-link block" href="{{route('lessons.show',['lesson'=>$other->slug])}}">{{ $other->title }}</a>@endforeach
        </details>
        <details><summary class="cursor-pointer font-semibold">Programming dictionary</summary>
            <label>Find a term<input class="field block w-full" type="search" data-lookup placeholder="Try foreign key or DataFrame"></label>
            <p class="muted text-sm">Select a supported term in a lesson to see its definition beside the reading timer.</p>
            <dl class="max-h-64 overflow-auto" aria-live="polite">@foreach(Illuminate\Support\Facades\File::json(resource_path('diagnostics/glossary.json')) as $name=>$text)<dt class="mt-3 font-bold">{{ $name }}</dt><dd>{{ $text }}</dd>@endforeach</dl>
        </details>
    </div>
</details>
@endif
