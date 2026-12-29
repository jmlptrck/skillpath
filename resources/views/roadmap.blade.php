<x-layouts::app :title="isset($selected) ? 'Learning path' : 'Curriculum roadmap'">
    <div class="mx-auto max-w-4xl space-y-6">
        @isset($selected)
            <a class="text-link" href="{{ route('roadmap') }}" wire:navigate><flux:icon.arrow-left class="size-4" />All learning paths</a>
        @else
            <p class="muted text-sm">Choose either path. Your lesson progress is saved separately for each one.</p>
        @endisset
        <x-study-mode />
        @foreach ($paths as $path)
            <section class="card">
                <div class="mb-6 flex flex-wrap items-center gap-4">
                    <x-path-icon :slug="$path->slug" />
                    <div class="grow">
                        <h2 class="heading">{{ $path->title }}</h2>
                        <p class="muted mt-1 text-sm">{{ $path->summary }}</p>
                    </div>
                    @if ($next = $path->nextLesson())
                        <a class="primary" href="{{ route('lessons.show', ['lesson' => $next->slug]) }}" wire:navigate>
                            {{ $path->completedCount() ? 'Continue' : 'Start path' }} <flux:icon.arrow-right class="size-4" />
                        </a>
                    @else
                        <span class="text-sm font-bold text-emerald-600 dark:text-emerald-400">Path complete</span>
                    @endif
                </div>
                <x-path-progress :path="$path" />
                @if ($path->slug === 'python' && $path->lessons->contains('slug', 'py-decisions'))
                    <a class="text-link mt-4" href="{{ route('python.toolkit') }}" wire:navigate>Which Method Should I Use? · Debugging lab and reference library</a>
                @elseif ($path->slug === 'laravel' && $path->lessons->contains('slug', 'release-decision'))
                    <a class="text-link mt-4" href="{{ route('laravel.toolkit') }}" wire:navigate>Laravel projects, debugging lab and reference library</a>
                @endif
                @foreach ($path->lessons->groupBy('module_id') as $group)
                    @php($module = $group->first()->module)
                    <details class="mt-5 border-t pt-4 dark:border-white/10" @if (!$module?->number || ($next && $group->contains($next))) open @endif>
                        <summary class="cursor-pointer text-sm font-bold">
                            @if ($module?->number) <span class="text-accent-content">{{ $module->level }} · {{ $module->number }}.</span> @endif
                            {{ $module?->title ?? $path->title }}
                            <span class="muted ml-1 text-xs">{{ $group->filter->isComplete()->count() }}/{{ $group->count() }}</span>
                        </summary>
                        <ol class="mt-3">
                    @foreach ($group as $lesson)
                        @php($locked = !auth()->user()->free_study && $path->lessons->contains(fn ($prior) => $prior->course === $lesson->course && $prior->position < $lesson->position && !$prior->isComplete()))
                        <li>
                            <a class="group flex items-center gap-3 rounded-xl py-3 transition hover:bg-indigo-50 sm:px-3 dark:hover:bg-white/5" href="{{ route('lessons.show', ['lesson' => $lesson->slug]) }}" wire:navigate>
                                @if ($locked)
                                    <span class="muted grid size-9 shrink-0 place-items-center"><flux:icon.lock-closed class="size-5" /><span class="sr-only">Locked</span></span>
                                @elseif ($lesson->isComplete())
                                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-emerald-100 text-emerald-700">
                                        <flux:icon.check class="size-5" /><span class="sr-only">Completed</span>
                                    </span>
                                @else
                                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-indigo-50 text-sm font-bold text-accent-content dark:bg-white/5">{{ $loop->iteration }}</span>
                                @endif
                                <span class="text-sm font-semibold group-hover:text-accent-content">{{ $lesson->title }}</span>
                                <span class="muted ml-auto shrink-0 text-xs">{{ $lesson->minutes }} min</span>
                                <flux:icon.chevron-right class="muted size-4 shrink-0" />
                            </a>
                            @if (!$lesson->course && ($activity = $lesson->assessment))
                                <a class="action mt-3 w-full" href="{{ route('activities.show', ['assessment' => $activity->slug]) }}" wire:navigate>
                                    <flux:icon :name="$activity->type === 'quiz' ? 'clipboard-document-check' : 'beaker'" class="size-5 shrink-0" />
                                    {{ ucfirst($activity->type) }}: {{ $activity->title }}
                                </a>
                            @endif
                        </li>
                    @endforeach
                        </ol>
                        @foreach ($group->flatMap(fn ($lesson) => $lesson->exams) as $exam)
                            <a class="action mt-3 w-full" href="{{ route('activities.show', ['assessment' => $exam->slug]) }}" wire:navigate>
                                <flux:icon.clipboard-document-check class="size-5 shrink-0" /> @if ($exam->scope !== 'lab') {{ $exam->scope === 'module' ? 'Module exam' : 'Level exam' }} · @endif {{ $exam->title }}
                            </a>
                        @endforeach
                    </details>
                @endforeach
            </section>
        @endforeach
    </div>
</x-layouts::app>
