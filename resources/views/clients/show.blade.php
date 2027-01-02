<x-layouts::app :title="$item['title']">
    <div class="mx-auto max-w-4xl space-y-4 wrap-anywhere">
        <a class="text-link" href="{{route('clients.index')}}">← Client projects</a>
        <p class="eyebrow">{{ $item['name'] }} · {{ $steps->count() }}/6 milestones</p>
        <h2 class="heading">{{ $item['title'] }}</h2>
        <section class="card space-y-3">
            <p class="text-lg">{{ $item['request'] }}</p>
            <p>{{ $item['scope'] }}</p>
            <p><strong>Roles</strong> · {{ $item['roles'] }}</p>
            <p class="muted text-sm">Work outside SkillPath with fictional data. Preserve the client’s existing records. Support keyboard access, narrow screens and local installation. Do not include configuration secrets or real personal information.</p>
            <x-study-tracker/>
        </section>
        @if($steps->has(3))
            <section class="card space-y-2">
                <h3 class="font-bold">Change request from {{ $item['name'] }}</h3>
                <p>{{ $item['change'] }}</p>
                <h4 class="font-bold">Acceptance checklist</h4>
                <p>{{ $item['criteria'] }}</p>
            </section>
        @endif
        <h3 class="font-bold">Deliverables and evaluation</h3>
        <p class="muted text-sm">Self-assess each stage using the evidence below. Give full weight for reproducible passing evidence, half for incomplete evidence and zero for missing or failing work. No automated grade or XP is awarded.</p>
        @if(session('status'))<p role="status">{{session('status')}}</p>@endif
        @foreach($stages as $name=>$task)
            @php($n=$loop->iteration)
            <details class="card" @if($n===$steps->count()+1) open @endif>
                <summary class="cursor-pointer font-bold">{{ $n }} · {{ $name }} · {{ [10,15,25,20,20,10][$n-1] }} points {{ $steps->has($n)?'· saved':'' }}</summary>
                <p class="my-3">{{ $task }}</p>
                @if($n<=$steps->count()+1)
                    <form method="post" action="{{route('clients.record',['client'=>$client,'stage'=>$n])}}">@csrf
                        <label>{{ $name }} evidence<textarea class="field my-2 block w-full" rows="4" name="evidence" required minlength="30" maxlength="3000">{{ $steps[$n]??'' }}</textarea></label>
                        <button class="action">Save milestone {{ $n }}</button>
                    </form>
                @else
                    <p class="muted">Complete the earlier milestones to record this stage.</p>
                @endif
            </details>
        @endforeach
        @if($steps->count()===6)
            <form method="post" action="{{route('clients.submit',compact('client'))}}" enctype="multipart/form-data" class="card space-y-3">@csrf
                <h3 class="font-bold">Deliver to client</h3>
                <label class="block">Handover document with ERD, implementation excerpts, acceptance results and deployment instructions · TXT or Markdown, up to 1 MB
                    <input class="field mt-2 block w-full" type="file" name="report" accept=".txt,.md" required>
                </label>
                <label class="block">Limitations and pending work<textarea class="field block w-full" name="limitations" minlength="20" maxlength="3000" required>{{old('limitations')}}</textarea></label>
                <label class="block"><input type="checkbox" name="confirmed" required> I documented each acceptance test, including any failures.</label>
                <button class="primary">Submit handover</button>
            </form>
        @endif
        @if($reviews->total())
            <section class="card space-y-3">
                <h3 class="font-bold">Compare the changed business rule</h3>
                <p>{{ $item['why'] }}</p>
                <a class="text-link" href="{{route('clients.application',compact('client'))}}">Download {{ $item['title'] ?? $client }} reference application (ZIP)</a>
                <p>Extract to a separate empty practice folder. Follow README.md to start a local server with its own SQLite database. Use fictional records only. @if($client === 'C14') This project requires the optional Filament 5 practice dependencies. @endif Compare each role and change request with your own design.</p>
                <a class="text-link" href="{{route('clients.reference',compact('client'))}}">Download focused PHP reference and acceptance check</a>
                <p>From a separate folder use the actual path to your local autoloader. The reference checks one rule on fictional records. Test your full application separately.</p>
                <pre class="overflow-auto">php {{ $client }}.php "C:\path to SkillPath\vendor\autoload.php"</pre>
                @foreach($reviews as $review)
                    <details><summary class="cursor-pointer">Handover · {{ $review->created_at->timezone('Asia/Manila') }}</summary>
                        @foreach($review->responses as $label=>$text)<p class="mt-2 whitespace-pre-wrap">{{ $label }} · {{ $text }}</p>@endforeach
                        <a class="text-link" href="{{route('clients.report',['submission'=>$review])}}">Download submitted document</a>
                    </details>
                @endforeach
                {{ $reviews->links() }}
            </section>
        @endif
    </div>
</x-layouts::app>
