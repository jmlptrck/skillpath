<x-layouts::app title="Search">
    <form class="card flex flex-wrap gap-3">
        <input type="search" name="q" aria-label="Search the curriculum" value="{{ request('q') }}" maxlength="150"
            class="field grow basis-60" placeholder="Search lessons, modules, topics or code…" />
        <x-path-filter :paths="$paths" />
        <select name="difficulty" class="field" aria-label="Difficulty">
            <option value="">All difficulties</option>
            @foreach (['Beginner', 'Intermediate', 'Advanced'] as $level)
                <option @selected(request('difficulty') === $level)>{{ $level }}</option>
            @endforeach
        </select>
        <button class="primary"><flux:icon.magnifying-glass class="size-4" />Search</button>
    </form>
    <div class="my-5 flex items-center justify-between">
        <h2 class="heading">{{ $lessons->count() }} {{ Str::plural('result', $lessons->count()) }}</h2>
        <a class="text-link" href="{{ route('search') }}" wire:navigate>Clear filters</a>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($lessons as $lesson)
            <section class="card">
                <p class="eyebrow">{{ ucfirst($lesson->learningPath->slug) }} · {{ $lesson->difficulty }}</p>
                <h3 class="heading mt-2"><a class="hover:text-accent-content" href="{{ route('lessons.show', ['lesson' => $lesson->slug]) }}" wire:navigate>{{ $lesson->title }}</a></h3>
                <p class="muted mt-2 text-sm">{{ $lesson->module?->title }} · {{ $lesson->topic }} · {{ $lesson->minutes }} min</p>
                <div class="mt-4 flex flex-wrap gap-4">
                    <a class="text-link" href="{{ route('lessons.show', ['lesson' => $lesson->slug]) }}" wire:navigate>View lesson</a>
                    @if ($lesson->assessment)
                        <a class="text-link" href="{{ route('activities.show', ['assessment' => $lesson->assessment->slug]) }}" wire:navigate>{{ $lesson->assessment->title }}</a>
                    @endif
                </div>
            </section>
        @empty
            <p class="empty col-span-full">No matches. Try “routing” or “CSV”, or clear a filter.</p>
        @endforelse
    </div>
</x-layouts::app>
