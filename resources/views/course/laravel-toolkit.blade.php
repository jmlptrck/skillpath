<x-layouts::app title="Laravel workshop">
    <div class="mx-auto max-w-4xl space-y-5 [overflow-wrap:anywhere]">
        <a class="text-link" href="{{ route('paths.show', ['path' => 'laravel']) }}" wire:navigate>Back to Laravel</a>
        <section class="card space-y-4">
            <h2 class="heading">Laravel workshop</h2>
            <nav class="flex flex-wrap gap-3" aria-label="Workshop sections">
                @foreach (['projects' => 'Projects', 'debugging' => 'Debugging lab', 'reference' => 'Reference library'] as $key => $label)
                    <a class="{{ $section === $key ? 'primary' : 'action' }}" @if ($section === $key) aria-current="page" @endif
                        href="{{ route('laravel.toolkit', ['section' => $key]) }}" wire:navigate>{{ $label }}</a>
                @endforeach
            </nav>
            <form action="{{ route('laravel.toolkit') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="section" value="{{ $section }}">
                <label class="min-w-0 grow text-sm font-semibold">Search this section
                    <input class="mt-1 block w-full rounded-lg border border-zinc-400 bg-transparent p-2" type="search" name="q" value="{{ $query }}" maxlength="100">
                </label>
                @if ($section === 'reference')
                    <label class="py-2 text-sm"><input type="checkbox" name="saved" value="1" @checked(request()->boolean('saved'))> Bookmarked only</label>
                @endif
                <button class="action">Search</button>
            </form>
            <p class="muted text-sm">
                {{ $entries->count() }} {{ $entries->count() === 1 ? 'result' : 'results' }} ·
                @if ($section === 'projects')
                    Build in a separate practice folder. Compare your results with the acceptance tests before opening the implementation lessons. Self-score out of ten.
                @elseif ($section === 'debugging')
                    Predict the cause, write your repair locally and check the expected behavior before opening the solution.
                @else
                    Bookmark a reference to save its lesson in your personal library.
                @endif
            </p>
        </section>
        @forelse ($entries as $entry)
            <details class="card min-w-0">
                <summary class="cursor-pointer font-bold">{{ $entry['title'] }}</summary>
                <div class="mt-4 space-y-4 text-sm leading-6">
                    @if ($section === 'projects')
                        <p class="eyebrow">{{ $entry['overview'] }}</p>
                        <p>{{ $entry['scenario'] }} {{ $entry['objectives'] }}</p>
                        <p class="rounded-lg bg-indigo-50 p-3 font-semibold dark:bg-indigo-500/10">{{ $entry['diagram'] }}</p>
                        <dl class="grid gap-3">
                            @foreach (['requirements' => 'Requirements', 'database' => 'Data model', 'pages' => 'Screens', 'interface' => 'Interface', 'milestones' => 'Milestones', 'behavior' => 'Expected behavior', 'tests' => 'Acceptance tests', 'rubric' => 'Scoring', 'extensions' => 'Stretch goal'] as $key => $label)
                                <div><dt class="font-bold">{{ $label }}</dt><dd>{{ $entry[$key] }}</dd></div>
                            @endforeach
                        </dl>
                        <details>
                            <summary class="cursor-pointer font-semibold">Implementation lessons and worked examples</summary>
                            @foreach ($entry['implementation'] as $slug)
                                <a class="text-link mt-3 block" href="{{ route('lessons.show', ['lesson' => $slug]) }}#examples" wire:navigate>{{ $lessons[$slug]->title }}</a>
                            @endforeach
                        </details>
                    @else
                        @php($lesson = $lessons[$entry['lesson']])
                        @if ($section === 'debugging')
                            <pre class="overflow-x-auto rounded-lg bg-zinc-900 p-3 text-zinc-100">{{ $entry['broken'] }}</pre>
                            <p><strong>Observed</strong> · {{ $entry['symptom'] }}</p>
                            <p><strong>Expected</strong> · {{ $entry['expected'] }}</p>
                            <details><summary class="cursor-pointer font-semibold">Hint</summary>{{ $entry['hint'] }}</details>
                            <details>
                                <summary class="cursor-pointer font-semibold">Diagnosis and repair</summary>
                                <p>{{ $entry['cause'] }}</p>
                                <pre class="my-3 overflow-x-auto rounded-lg bg-zinc-900 p-3 text-zinc-100">{{ $entry['fix'] }}</pre>
                                <p>{{ $entry['prevention'] }}</p>
                            </details>
                        @else
                            <p>{{ $entry['terms'] }}</p>
                            <p>{{ $entry['syntax'] }}</p>
                            <pre class="overflow-x-auto rounded-lg bg-zinc-900 p-3 text-zinc-100">{{ $entry['example']['code'] }}</pre>
                            <p><strong>Expected result</strong> · {{ $entry['example']['output'] }}</p>
                            <p><strong>Watch for</strong> · {{ $entry['tip'] }}</p>
                            <x-bookmark :lesson="$lesson" :saved="$saved->has($lesson->id)" />
                        @endif
                        <a class="text-link" href="{{ route('lessons.show', ['lesson' => $lesson->slug]) }}" wire:navigate>Open {{ $lesson->title }}</a>
                    @endif
                </div>
            </details>
        @empty
            <p class="card">No matches. <a class="text-link" href="{{ route('laravel.toolkit', ['section' => $section]) }}" wire:navigate>Clear filters</a></p>
        @endforelse
    </div>
</x-layouts::app>
