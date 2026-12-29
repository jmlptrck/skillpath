<div class="mx-auto max-w-3xl space-y-5">
    <a class="text-link" href="{{ route('lessons.show', ['lesson' => $assessment->lesson->slug]) }}" wire:navigate>
        <flux:icon.book-open class="size-5" /> Review lesson: {{ $assessment->lesson->title }}
    </a>
    <section class="card">
        <h2 class="text-2xl font-extrabold tracking-tight">{{ $assessment->title }}</h2>
        <p class="muted mt-3 text-sm leading-6">
            {{ $practice ? 'Practice mode · Check one answer at a time. These answers do not affect grades, XP or your history. Changing modes clears this round.' : $assessment->instructions }}
        </p>
        @if ($assessment->slug === 'level-6-exam')
            <h3 class="heading mt-4">Practical exam · Receiving desk</h3>
            <p>In the Module 16 practice folder build a desk with ID ops at /stock, a required integer qty from 1 through 50, a searchable sortable sku, and an approve action requiring confirmation. Report how many of 2, 5, 4 and 9 are strictly below five. Explain how you would prevent a second approval.</p>
            <p class="muted mt-2">Grade your local work separately. Award two points each for panel identity, quantity limits, column behavior, confirmed approval with duplicate protection, and the reconciled count. The 50 submitted answers determine your recorded score. Your PHP stays on your device.</p>
            @if ($score !== null)
                <details class="mt-4">
                    <summary class="cursor-pointer font-semibold">Practical reference solution</summary>
                    <pre class="overflow-auto text-sm">{{ file_get_contents(resource_path('courses/laravel/setups/receiving.php')) }}</pre>
                    <p>Expected output is ops /stock qty 1–50 sku approve 2. The two qualifying quantities are 2 and 4. In the write callback authorize the actor and atomically transition only a pending receipt to approved. Require exactly one affected row before incrementing stock in the same transaction.</p>
                </details>
            @endif
        @elseif ($assessment->scope === 'lab')
            <a class="action mt-4" href="{{ route('python.laboratory', ['assessment' => $assessment->slug]) }}" download>
                Download {{ (new App\Learning\CourseCatalog('python'))->labFile($assessment->slug) }}
            </a>
            @if ($score !== null)
                <h3 class="heading mt-4">Reference solution</h3>
                <pre class="overflow-auto text-sm">{{ $assessment->questions[0]['reference'] }}</pre>
            @endif
        @elseif ($assessment->lesson->course && $score === null)
            <button type="button" wire:click="switchMode" wire:loading.attr="disabled" class="action mt-3">
                {{ $practice ? 'Start graded round' : 'Start ungraded practice' }}
            </button>
        @endif
        @if ($assessment->type === 'practice')
            <a class="action mt-4" href="{{ route('sales.download') }}" download>
                <flux:icon.arrow-down-tray class="size-5" />Download store-sales.csv
            </a>
        @endif
        @if ($latest && $score === null)
            <p class="mt-4 text-sm font-semibold text-accent-content">Last score: {{ $latest->score }} / {{ $latest->total }}</p>
        @endif
        @if ($assessment->lesson->course && $history->isNotEmpty())
            <details class="mt-4">
                <summary class="cursor-pointer text-sm font-semibold">Score history ({{ $history->count() }})</summary>
                @foreach ($history as $entry)
                    <a class="text-link mt-3 block text-sm" href="{{ route('attempts.show', ['attempt' => $entry->id]) }}" wire:navigate>
                        {{ $entry->created_at->setTimezone('Asia/Manila')->format('M j, Y · g:i A') }} · {{ $entry->score }}/{{ $entry->total }} · Review
                    </a>
                @endforeach
            </details>
        @endif
    </section>
    <form wire:submit="submit" class="space-y-5" novalidate>
        @foreach ($order as $index)
            @php($question = $assessment->questions[$index])
            <div class="card" wire:key="question-{{ $index }}">
                <fieldset class="min-w-0 wrap-anywhere" @disabled($score !== null || isset($checked[$index]))>
                    <legend class="mb-4 font-semibold">
                        @isset($question['difficulty']) <span class="eyebrow mb-2 block">{{ $question['difficulty'] }} · {{ $question['topic'] }}</span> @endisset
                        {{ $loop->iteration }}. <span class="whitespace-pre-wrap">{{ $question['prompt'] }}</span>
                    </legend>
                    @isset($question['choices'])
                        @php($multi = ($question['format'] ?? '') === 'multi')
                        @if ($multi) <p class="muted mb-2 text-sm">Select all that apply.</p> @endif
                        <div class="space-y-2">
                            @foreach ($choices[$index] as $choice)
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm has-checked:border-indigo-500 has-checked:bg-indigo-50 dark:border-white/15 dark:has-checked:bg-indigo-500/15">
                                    <input class="size-4 shrink-0 accent-indigo-600" type="{{ $multi ? 'checkbox' : 'radio' }}" name="question-{{ $index }}{{ $multi ? '[]' : '' }}" value="{{ $choice }}" wire:model="answers.{{ $index }}">
                                    {{ $choice }}
                                </label>
                            @endforeach
                        </div>
                    @elseif (($question['format'] ?? null) === 'text')
                        <input class="field w-full" maxlength="250" aria-label="Answer to question {{ $loop->iteration }}" wire:model="answers.{{ $index }}" />
                    @elseif (($question['format'] ?? null) === 'code')
                        <textarea class="field w-full font-mono" rows="3" maxlength="250" aria-label="Your code" spellcheck="false" wire:model="answers.{{ $index }}"></textarea>
                    @else
                        <label class="flex items-center gap-3 text-sm font-medium">
                            USD
                            <input class="w-full max-w-56 rounded-lg border border-slate-300 px-3 py-2.5 dark:border-white/20" type="text" inputmode="decimal" wire:model="answers.{{ $index }}">
                        </label>
                    @endisset
                    @error("answers.$index")
                        <p class="mt-3 text-sm font-semibold text-red-600 dark:text-red-300" role="alert">{{ $message }}</p>
                    @enderror
                </fieldset>
                @if ($practice && !isset($checked[$index]))
                    <button class="action mt-3" type="button" wire:click="checkOne({{ $index }})" wire:loading.attr="disabled">Check this answer</button>
                @elseif ($score !== null || isset($checked[$index]))
                    <p class="mt-4 text-sm leading-6 wrap-anywhere">
                        @if ($checked[$index] ?? $this->correct($index))
                            <strong class="text-emerald-600 dark:text-emerald-400">Correct.</strong>
                        @else
                            <strong class="text-red-600 dark:text-red-300">Correct answer: {{ $question['answer'] }}.</strong>
                        @endif
                        {{ $question['explanation'] }}
                        @isset($question['incorrect']) {{ $question['incorrect'] }} @endisset
                        @if ($assessment->scope !== 'lesson' && isset($question['lesson']))
                            <a class="text-link" href="{{ route('lessons.show', ['lesson' => $question['lesson']]) }}" wire:navigate>Review {{ $question['topic'] }}</a>
                        @endif
                    </p>
                @endif
            </div>
        @endforeach
        @error('answers') <p role="alert">{{ $message }}</p> @enderror
        @if ($practice)
            <div class="card flex flex-wrap items-center gap-3">
                <span role="status">{{ count($checked) }} / {{ count($order) }} checked · {{ count(array_filter($checked)) }} correct</span>
                <button class="action" type="button" wire:click="retry">Practice again</button>
                <button class="primary" type="button" wire:click="switchMode">Start graded round</button>
            </div>
        @elseif ($score === null)
            <button type="submit" class="primary" wire:loading.attr="disabled">
                <span wire:loading.remove>Check answers</span><span wire:loading>Checking…</span><flux:icon.arrow-right class="size-4" />
            </button>
        @else
            <div class="card flex flex-wrap items-center gap-4">
                <strong class="heading mr-auto" role="status">Score: {{ $score }} / {{ count($assessment->questions) }}</strong>
                @if ($assessment->scope !== 'lesson')
                    <a class="text-link" href="{{ route('roadmap') }}" wire:navigate>
                        {{ $score * 5 >= count($assessment->questions) * 4 ? 'Exam passed' : 'Below 80%' }} · Roadmap
                    </a>
                @elseif ($assessment->lesson->course)
                    <a class="text-link" href="{{ route('lessons.show', ['lesson' => $assessment->lesson->slug]) }}#complete">
                        {{ $score * 5 >= count($assessment->questions) * 4 ? 'Mastered · Return to finish' : 'Below 80% · Review lesson' }}
                    </a>
                @endif
                <button class="action" type="button" wire:click="retry">Try again</button>
                @if ($score < count($assessment->questions))
                    <a class="text-link" href="{{ route('review') }}" wire:navigate>Review mistakes</a>
                @endif
                <a class="primary" href="{{ route('dashboard') }}" wire:navigate>Dashboard</a>
            </div>
        @endif
    </form>
</div>
