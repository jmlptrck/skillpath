<x-layouts::app title="Bookmarks">
    <form class="mb-5 flex flex-wrap gap-3">
        <x-path-filter :paths="$paths" />
        <button class="primary">Filter bookmarks</button>
    </form>
    <div class="space-y-4">
        @forelse ($bookmarks as $bookmark)
            @php($lesson = $bookmark->lesson ?? $bookmark->assessment->lesson)
            <section class="card flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="eyebrow mb-2">{{ ucfirst($lesson->learningPath->slug) }} · {{ $bookmark->assessment?->type ?? 'Lesson' }}</p>
                    <a class="heading hover:text-accent-content" href="{{ $bookmark->assessment ? route('activities.show', ['assessment' => $bookmark->assessment->slug]) : route('lessons.show', ['lesson' => $lesson->slug]) }}" wire:navigate>
                        {{ $bookmark->assessment?->title ?? $lesson->title }}
                    </a>
                </div>
                <x-bookmark :lesson="$lesson" :assessment="$bookmark->assessment" :saved="true" />
            </section>
        @empty
            <p class="empty">No bookmarks here yet. Open a <a class="text-link" href="{{ route('roadmap') }}" wire:navigate>lesson or activity</a> to save it.</p>
        @endforelse
    </div>
</x-layouts::app>
