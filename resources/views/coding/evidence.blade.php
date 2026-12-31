<x-layouts::app title="Submission review">
    @php
        $review = $check->review;
        $final = $review?->score;
        $marks = \App\Coding\ReviewRubric::MARKS;
    @endphp
    <div class="mx-auto min-w-0 max-w-4xl space-y-4 text-sm">
        <a class="text-link" href="{{ route($grading?'coding.inbox':'coding.history') }}" wire:navigate>← {{ $grading?'Review requests':'Coding history' }}</a>
        <header class="space-y-2">
            <p class="eyebrow">{{ $version }} · {{ $task }} · Attempt {{ $check->generation }} · {{ $check->hints }} hints</p>
            <h2 class="heading">{{ $exercise['title'] }}</h2>
            <p>{{ $exercise['problem'] }}</p>
            <p>{{ $exercise['expected'] }}</p>
        </header>
        @if($errors->any())<p role="alert" class="font-semibold text-rose-700 dark:text-rose-300">{{ $errors->first() }}</p>@endif
        <section class="card min-w-0 space-y-3">
            <h3 class="font-bold">{{ $check->automaticPoints() }}/60 automatic points ·
                @if($final !== null)
                    {{ $final - $check->automaticPoints() }}/40 manual points · Final {{ $final }}/100 · {{ $final >= 80?'Mastery reached':'Below 80% mastery' }}
                @else
                    40 points pending · No final grade
                @endif
            </h3>
            @if($final !== null)
                <p class="whitespace-pre-wrap wrap-anywhere">{{ $review->advice }}</p>
                <p class="muted">Reviewed {{ $review->finalized_at->timezone('Asia/Manila')->format('M j, Y H:i') }} PHT</p>
            @endif
            <details><summary class="cursor-pointer font-semibold">Automatic checks</summary>
                @foreach(json_decode($check->feedback,true) as $item)
                    <p class="mt-2 wrap-anywhere">{{ $item['label'] }} · {{ $item['ok']?'Matched':$item['detail'] }}</p>
                @endforeach
            </details>
            <h3 class="font-semibold">Submitted reasoning</h3>
            <p class="whitespace-pre-wrap wrap-anywhere">{{ $check->notes }}</p>
            @foreach(['Submitted source'=>$check->source,'Reported output'=>$check->output,'Input setup'=>$exercise['setup']] as $label=>$body)
                <details @if($grading && $loop->first) open @endif>
                    <summary class="cursor-pointer font-semibold">{{ $label }}</summary>
                    <pre class="mt-2 max-h-96 overflow-auto whitespace-pre-wrap rounded-lg bg-slate-900 p-3 text-slate-100 wrap-anywhere">{{ $body }}</pre>
                </details>
            @endforeach
        </section>
        <section class="card space-y-3">
            <h3 class="font-bold">{{ $grading?'Evaluate this submission':($final===null?'Self-assessment':'Reviewer assessment') }}</h3>
            @if($grading)
                <p>Read the code as text. Never run it. Award full credit for clear evidence, partial credit for an incomplete step and zero for absent or incorrect evidence. Accept equivalent solutions.</p>
                <form method="post" action="{{ route('coding.grade',compact('ticket')) }}" class="space-y-4">
                @csrf
            @elseif($final===null)
                <p>Compare the submitted work with these criteria. Ticks are private to this page and do not change your score. Code and interpretation each carry 20 points.</p>
            @endif
            @foreach($criteria as $key=>$description)
                @if($grading)
                    <fieldset>
                        <legend class="mb-2 font-medium">{{ $description }}</legend>
                        <div class="flex flex-wrap gap-3">
                            @foreach($marks as $choice=>$points)
                                <label><input type="radio" required name="decisions[{{ $key }}]" value="{{ $choice }}" @checked(old('decisions.'.$key)===$choice)> {{ ucfirst($choice) }} ({{ $points }})</label>
                            @endforeach
                        </div>
                    </fieldset>
                @elseif($final!==null)
                    <p><strong>{{ $marks[$review->decisions[$key]] }}/10</strong> · {{ $description }}</p>
                @else
                    <label class="block"><input type="checkbox"> {{ $description }}</label>
                @endif
            @endforeach
            @if($grading)
                <label class="block font-medium">Identify supporting evidence and one concrete next step
                    <textarea name="advice" class="field mt-2 block w-full" required minlength="15" maxlength="2000" rows="4">{{ old('advice') }}</textarea>
                </label>
                <p>Finalizing locks this review and ends your access to the submission.</p>
                <button class="primary">Finalize review</button>
                </form>
            @endif
        </section>
        @unless($grading)
            @if($final===null)
                <section class="card space-y-3">
                    <h3 class="font-bold">Manual review</h3>
                    @if($review)
                        <p>Awaiting reviewer · Request #{{ $review->id }}. You can withdraw access before grading. This cannot recall anything already read.</p>
                        <form method="post" action="{{ route('coding.withdraw',['check'=>$check,'ticket'=>$review->ticket]) }}">
                            @csrf @method('delete')
                            <button class="action">Withdraw request</button>
                        </form>
                    @elseif($share)
                        <form method="post" action="{{ $share }}" class="space-y-3">
                            @csrf
                            <label class="block"><input type="checkbox" name="consent" value="1" required>
                                Share this submission’s code, notes, reported output, hints count and automatic checks with <strong>{{ $reviewer->name }}</strong> in {{ $team->name }} for grading.
                            </label>
                            <button class="primary">Request review</button>
                        </form>
                    @else
                        <p>No separate reviewer is configured for this team. Your submission stays private. See the Windows guide in README.md for optional reviewer setup.</p>
                    @endif
                    <p class="muted">The first reviewed independent or exam pass at 80% or higher without hints earns 20 XP per investigation. Guided practice earns no XP.</p>
                </section>
            @endif
            <a href="{{route('coding.show',['kind'=>'drill','ref'=>$ref,'task'=>$task])}}" class="text-link block" wire:navigate>Open current attempt →</a>
        @endunless
    </div>
</x-layouts::app>
