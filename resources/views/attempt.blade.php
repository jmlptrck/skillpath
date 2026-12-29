<x-layouts::app title="Review answers">
    <div class="mx-auto max-w-3xl space-y-5">
        <section class="card space-y-3">
            <h2 class="heading">{{ $record->assessment->title }}</h2>
            <p>{{ $record->created_at->setTimezone('Asia/Manila')->format('M j, Y · g:i A') }} · {{ $record->score }} / {{ $record->total }}</p>
            <a class="text-link" href="{{ route('activities.show', ['assessment' => $record->assessment->slug]) }}" wire:navigate>Return to assessment</a>
        </section>
        @isset($record->questions[0]['reference'])
            <details class="card"><summary>Reference solution</summary>
                <pre class="overflow-auto text-sm">{{ $record->questions[0]['reference'] }}</pre>
            </details>
        @endisset
        @foreach ($record->questions as $index => $item)
            <article class="card space-y-3 text-sm leading-6 wrap-anywhere">
                <p class="eyebrow">{{ \App\Models\Assessment::correct($item, $record->answers[$index]) ? 'Correct' : 'Incorrect' }} · {{ $item['topic'] ?? $record->assessment->title }}</p>
                <h3 class="whitespace-pre-wrap text-base font-bold">{{ $item['prompt'] }}</h3>
                <p>Your answer · {{ $record->answers[$index] }}</p>
                <p class="font-bold">Correct answer · {{ $item['answer'] }}</p>
                <p>{{ $item['explanation'] }} {{ $item['incorrect'] ?? '' }}</p>
                @isset($item['lesson'])
                    <a href="{{ route('lessons.show', ['lesson' => $item['lesson']]) }}" class="text-link" wire:navigate>Review related lesson</a>
                @endisset
            </article>
        @endforeach
    </div>
</x-layouts::app>
