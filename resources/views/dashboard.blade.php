<x-layouts::app title="Dashboard">
    <livewire:pages::teams.pending-invitations-modal />

    @php($next = $resume ?? $upNext->first())
    <section class="hero flex min-h-54 items-center p-6 sm:px-9">
        <div class="min-w-0 md:w-3/5">
            <h2 class="text-[26px] font-extrabold tracking-tight wrap-anywhere sm:text-3xl">Welcome{{ $completed ? ' back' : '' }}, {{ Str::before(auth()->user()->name, ' ') }}!</h2>
            @if ($next)
                <p class="mt-2 text-sm font-medium text-indigo-100 sm:text-base">{{ $resume ? 'Resume' : 'Up next' }}: {{ $next->title }}</p>
                <a class="action mt-6 bg-white px-5 text-indigo-700 hover:bg-indigo-50 dark:bg-white dark:hover:bg-indigo-50" href="{{ route('lessons.show', ['lesson' => $next->slug]) }}" wire:navigate>
                    <flux:icon.play variant="solid" class="size-4" /> {{ $completed || $resume ? 'Continue learning' : 'Start learning' }}
                </a>
            @else
                <p class="mt-2 text-indigo-100">{{ $total ? 'All lessons complete. Revisit a skill or check your knowledge.' : 'No lessons are published yet.' }}</p>
                <a class="action mt-6 bg-white text-indigo-700 dark:bg-white" href="{{ route('roadmap') }}" wire:navigate>View roadmap <flux:icon.arrow-right class="size-4" /></a>
            @endif
        </div>
        <x-study-art class="absolute right-[1%] hidden h-full w-[43%] md:block" />
    </section>

    <x-daily-overview />
    <div class="mb-4 flex flex-wrap gap-4 text-sm">
        <strong>What Should I Study Next?</strong>
        @foreach(['python','laravel'] as $track)
            <a class="text-link" href="{{ route('coding.next',compact('track')) }}" wire:navigate>{{ ucfirst($track) }} recommendations →</a>
        @endforeach
        <a class="text-link" href="{{route('skills')}}" wire:navigate>Check skill requirements →</a>
    </div>
    <x-study-summary :study="$study" :xp="$xp" />
    <a class="card mt-5 flex flex-wrap justify-between gap-2" href="{{ route('practice.dashboard') }}" wire:navigate>
        <span class="font-bold">Business Analytics Practice Lab</span>
        <span class="text-link">{{ auth()->user()->practiceRuns()->where('score','>=',80)->distinct()->count('activity') }} mastered · Open lab →</span>
    </a>
    <section class="my-7">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h2 class="heading text-xl">My learning paths</h2>
            <a class="text-link" href="{{ route('roadmap') }}" wire:navigate>View roadmap <flux:icon.arrow-right class="size-4" /></a>
        </div>
        <div class="grid gap-5 md:grid-cols-2">
            @foreach ($paths as $path)
                <a href="{{ route('paths.show', ['path' => $path->slug]) }}" class="card group flex flex-col transition hover:-translate-y-0.5 hover:border-indigo-300 hover:shadow-md" wire:navigate>
                    <div class="mb-6 flex grow items-center gap-3.5">
                        <x-path-icon :slug="$path->slug" />
                        <div>
                            <h3 class="text-base font-bold tracking-tight lg:text-[17px]">{{ $path->title }}</h3>
                            <p class="muted mt-1 flex items-center gap-1.5 text-xs font-medium">
                                <flux:icon.book-open class="size-4" /> {{ $path->lessons->count() }} lessons
                                <flux:icon.clock class="ml-2 size-4" /> {{ $path->lessons->sum('minutes') }} min
                            </p>
                        </div>
                        <flux:icon.chevron-right class="ml-auto size-4 shrink-0 text-slate-400 group-hover:text-accent-content" />
                    </div>
                    <x-path-progress :path="$path" />
                </a>
            @endforeach
        </div>
    </section>

    <div class="grid gap-5 md:grid-cols-2">
        <section class="card">
            <h2 class="heading">Overall progress</h2>
            <div class="mt-6 flex flex-wrap items-center justify-center gap-5 xl:gap-8">
                <div class="relative size-33 shrink-0">
                    <canvas data-progress="{{ $completed }}" data-total="{{ $total }}" aria-hidden="true"></canvas>
                    <div class="pointer-events-none absolute inset-0 grid content-center text-center">
                        <strong class="text-2xl font-extrabold">{{ round(100 * $completed / max(1, $total)) }}%</strong>
                        <span class="muted text-xs font-medium">Complete</span>
                    </div>
                </div>
                <dl class="min-w-43 grow space-y-4 text-sm font-medium">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="flex items-center gap-2"><flux:icon.book-open class="size-5 text-indigo-500" />Lessons</dt>
                        <dd class="font-bold">{{ $completed }} / {{ $total }}</dd>
                    </div>
                    @foreach (['Quiz' => $quiz, 'Practice' => $practice] as $label => $attempt)
                        <div class="flex items-center justify-between gap-2">
                            <dt class="flex items-center gap-2">
                                <flux:icon :name="$label === 'Quiz' ? 'clipboard-document-check' : 'beaker'" :class="$label === 'Quiz' ? 'size-5 text-violet-500' : 'size-5 text-teal-500'" />
                                {{ $label }}
                            </dt>
                            <dd class="text-xs font-semibold">{{ $attempt ? $attempt->score.' / '.$attempt->total : 'Not taken' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>
        <section class="card">
            <h2 class="heading">Recommended lessons</h2>
            <div class="mt-2 divide-y divide-slate-100 dark:divide-white/10">
                @forelse ($upNext as $lesson)
                    <a class="group flex items-center gap-3 py-3 last:pb-0" href="{{ route('lessons.show', ['lesson' => $lesson->slug]) }}" wire:navigate>
                        <span class="brand-icon {{ $lesson->learningPath->slug }} size-5" aria-hidden="true"></span>
                        <span class="text-sm font-semibold group-hover:text-accent-content">{{ $lesson->title }}</span>
                        <span class="muted ml-auto shrink-0 text-xs">{{ $lesson->minutes }} min</span>
                        <flux:icon.chevron-right class="muted size-4 shrink-0" />
                    </a>
                @empty
                    <p class="muted pt-4 text-sm">No remaining lessons.</p>
                @endforelse
            </div>
        </section>
        <section class="card">
            <h2 class="heading">Recent activity</h2>
            <div class="mt-4 space-y-4">
                @forelse ($recent as $item)
                    <div class="flex items-center justify-between gap-2 text-sm">
                        <div>{{ $item['label'] }}<p class="muted mt-1 text-xs">{{ $item['date']->setTimezone('Asia/Manila')->format('M j, g:i A') }}</p></div>
                        <strong class="shrink-0">{{ $item['result'] }}</strong>
                    </div>
                @empty
                    <p class="muted text-sm">Complete a lesson or try an activity to start your history.</p>
                @endforelse
            </div>
        </section>
        <section class="card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="heading">Milestones</h2>
                <a class="text-link" href="{{ route('achievements') }}" wire:navigate>All achievements</a>
            </div>
            @foreach ($milestones as $name => $badge)
                <div>
                    <p class="mb-2 flex justify-between text-sm font-medium">{{ $name }} <span>{{ $badge['value'] }}/{{ $badge['target'] }}</span></p>
                    <x-meter :label="$name" :value="$badge['value']" :max="$badge['target']" />
                </div>
            @endforeach
            @if ($earned->isNotEmpty())
                <p class="eyebrow">Recently earned</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($earned as $name => $badge)
                        <span class="flex items-center gap-1.5 text-xs font-semibold"><flux:icon.trophy class="size-4 text-amber-500" />{{ $name }}</span>
                    @endforeach
                </div>
            @endif
        </section>
        @if ($weak->isNotEmpty())
            <section class="card md:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="heading">Topics to revisit</h2><a class="text-link" href="{{ route('review') }}" wire:navigate>Review mistakes</a></div>
                <x-topics :topics="$weak" />
            </section>
        @endif
    </div>
</x-layouts::app>
