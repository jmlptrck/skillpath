<x-layouts::app title="Review mistakes">
    <div class="mx-auto max-w-3xl space-y-5">
        <p class="muted text-sm leading-6">Retry a question without changing the original score. Your retry counts toward topic accuracy, not quiz XP.</p>
        @forelse ($mistakes as $row)
            @php
                $attempt = $row['attempt'];
                $question = $row['question'];
                $index = $row['index'];
                $latest = $retries->get($attempt->id.':'.$index)?->first();
            @endphp
            <article class="card space-y-4 wrap-anywhere" id="mistake-{{ $attempt->id }}-{{ $index }}">
                <p class="eyebrow">{{ $row['topic'] }} · {{ $attempt->created_at->setTimezone('Asia/Manila')->format('M j, g:i A') }}</p>
                <h2 class="heading whitespace-pre-wrap">{{ $question['prompt'] }}</h2>
                <p class="text-sm"><strong>My answer:</strong> {{ $row['answer'] }}</p>
                <details class="rounded-xl bg-indigo-50 p-4 text-sm leading-6 dark:bg-indigo-400/10" open>
                    <summary class="cursor-pointer font-semibold">Correct answer and explanation</summary>
                    <p class="my-1 font-bold text-accent-content">{{ $question['answer'] }}</p>
                    <p>{{ $question['explanation'] }} {{ $question['incorrect'] ?? '' }}</p>
                </details>
                <div class="flex flex-wrap gap-3">
                    <a class="text-link" href="{{ route('lessons.show', ['lesson' => $row['lesson']->slug]) }}" wire:navigate>{{ $row['lesson']->title }}</a>
                    <a class="text-link" href="{{ route('activities.show', ['assessment' => $row['activity']->slug]) }}" wire:navigate>Retry full activity</a>
                </div>
                @if ($latest)
                    <p role="status" class="text-sm font-semibold">Last retry: {{ $latest['answer'] }} · {{ $latest['correct'] ? 'Correct' : 'Incorrect' }}</p>
                @endif
                <form method="POST" class="flex flex-wrap gap-3" action="{{ route('review.retry', ['attempt' => $attempt->id, 'index' => $index]) }}">
                    @csrf
                    @if (($question['format'] ?? '') === 'multi')
                        <fieldset class="space-y-2">
                            <legend>Select all that apply</legend>
                            @foreach ($question['choices'] as $choice)
                                <label class="block text-sm"><input type="checkbox" name="answer[]" value="{{ $choice }}"> {{ $choice }}</label>
                            @endforeach
                        </fieldset>
                    @elseif (isset($question['choices']))
                        <select class="field max-w-full grow" name="answer" required aria-label="Your retry answer">
                            <option value="">Choose an answer</option>
                            @foreach ($question['choices'] as $choice)
                                <option value="{{ $choice }}">{{ $choice }}</option>
                            @endforeach
                        </select>
                    @elseif (($question['format'] ?? null) === 'text')
                        <input class="field grow" name="answer" required maxlength="250" aria-label="Your retry answer">
                    @elseif (($question['format'] ?? null) === 'code')
                        <textarea class="field w-full font-mono" rows="3" name="answer" maxlength="250" aria-label="Your retry answer" spellcheck="false" required></textarea>
                    @else
                        <input class="field grow" name="answer" inputmode="decimal" required aria-label="Your retry answer" placeholder="Amount in USD">
                    @endif
                    <button class="primary">Retry question</button>
                </form>
            </article>
        @empty
            <p class="empty">No mistakes to review. Incorrect answers from your quizzes and practice will appear here.</p>
        @endforelse
    </div>
</x-layouts::app>
