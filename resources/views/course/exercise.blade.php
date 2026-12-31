<details id="exercise-{{ $key }}" @if ($key === 'guided' || session('saved_task') === $key) open @endif
    x-data="{ step: 0, tried: @js((bool) $work) }">
    <summary>{{ $label }}{{ $work?->verified ? ' · Self-checked' : ($work ? ' · Draft' : '') }}</summary>
    <p>{{ $task['problem'] }}</p>
    <a class="text-link" href="{{ route('coding.show',['kind'=>'lesson','ref'=>$lesson->slug,'task'=>$key]) }}" target="_blank" rel="noopener">Open in Playground ↗</a>
    @if ($task['starter']) <pre class="my-3"><code class="language-{{ $language }}">{{ $task['starter'] }}</code></pre> @endif
    <p class="my-3 whitespace-pre-wrap text-sm"><strong>Acceptance check:</strong> {{ $task['expected'] }}</p>
    <form class="grid gap-3" method="POST" action="{{ route('lessons.exercise', ['lesson' => $lesson->slug, 'task' => $key]) }}">
        @csrf
        @method('PUT')
        <label class="text-sm font-semibold" for="source-{{ $key }}">Your {{ $key === 'debug' ? 'diagnosis and fix' : 'solution and observed output' }}</label>
        <textarea class="field w-full font-mono" id="source-{{ $key }}" name="source" rows="4" required maxlength="12000"
            x-on:input="tried = $el.value.trim().length > 0">{{ $work?->source }}</textarea>
        <label class="flex items-start gap-2 text-sm">
            <input type="checkbox" class="mt-1 accent-indigo-600" name="verified" value="1" @checked($work?->verified) />
            I ran this locally, confirmed the expected result and can explain why it works.
        </label>
        <div class="flex flex-wrap items-center gap-3">
            <button class="primary" type="submit">Save work</button>
            <button class="action" type="button" x-show="step < 4" x-bind:disabled="step === 3 && !tried"
                x-on:click="step++" x-text="step === 3 ? 'Reveal solution' : 'Hint ' + (step + 1)"></button>
            @if (session('saved_task') === $key) <span role="status" class="text-sm text-accent-content">Work saved.</span> @endif
        </div>
    </form>
    <ol class="mt-3 list-decimal space-y-2 pl-6 text-sm">
        @foreach ($task['hints'] as $hint)
            <li class="whitespace-pre-wrap" x-cloak x-show="step >= {{ $loop->iteration }}">{{ $hint }}</li>
        @endforeach
    </ol>
    <p class="muted text-sm" x-cloak x-show="step === 3 && !tried">Write your attempt before revealing the solution.</p>
    <div x-cloak x-show="step === 4" class="mt-4 space-y-3">
        <h3 class="eyebrow">Reference solution</h3>
        <pre><code class="language-{{ $language }}">{{ $task['solution'] }}</code></pre>
        <p>{{ $task['why'] }}</p>
        <p><strong>Another approach:</strong> {{ $task['alternative'] }}</p>
        <button class="text-link" type="button" x-on:click="step = 0">Hide hints and solution</button>
    </div>
</details>
