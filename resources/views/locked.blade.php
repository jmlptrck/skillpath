<x-layouts::app title="Lesson locked">
    <div class="mx-auto max-w-2xl space-y-5">
        <section class="card">
            <flux:icon.lock-closed class="mb-5 size-8 text-accent-content" />
            <h2 class="heading">{{ $lesson->title }}</h2>
            <p class="muted my-4">This lesson has a prerequisite. Complete the next required lesson or switch to free study.</p>
            <a class="primary" href="{{ route('lessons.show', ['lesson' => $required->slug]) }}" wire:navigate>{{ $required->title }} <flux:icon.arrow-right class="size-4" /></a>
        </section>
        <x-study-mode />
    </div>
</x-layouts::app>
