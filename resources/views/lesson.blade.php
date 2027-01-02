<x-layouts::app title="Lesson">
    <div class="reader mx-auto space-y-5" x-data="{ size: Number(localStorage.getItem('reading-size')) || 17, width: localStorage.getItem('reading-width') || 'auto' }"
         x-bind:style="{ '--reading-size': size + 'px', maxWidth: ({narrow:'42rem',wide:'64rem',auto:'{{ isset($guide['frames'])?'64rem':'48rem' }}'})[width] }"
         x-init="$watch('size', value => localStorage.setItem('reading-size', value)); $watch('width', value => localStorage.setItem('reading-width',value))">
        <a class="text-link" href="{{ route('paths.show', ['path' => $path->slug]) }}" wire:navigate>
            <flux:icon.arrow-left class="size-4" />{{ $path->title }}
        </a>
        <div class="sticky top-0 z-10 rounded-xl border border-slate-200 bg-white/95 p-3 backdrop-blur dark:border-white/10 dark:bg-[#1b1d2e]/95">
            <x-study-tracker :lesson="$lesson" :position="$position" />
            <div hidden data-definition role="status" class="mt-1 text-sm">
                <span></span>
                <button class="text-link" type="button" x-on:click="$el.parentElement.hidden=true">Dismiss</button>
            </div>
        </div>
        <article class="card sm:p-8">
            <div class="muted mb-3 flex flex-wrap items-center gap-2 text-sm font-semibold">
                @if ($guide) Module {{ $lesson->module->number }} · @endif
                Lesson {{ $lesson->position % 1000 }} · Estimated time: {{ $lesson->minutes }} min
                @if ($lesson->isComplete())
                    <span class="text-emerald-600 dark:text-emerald-400">· Completed</span>
                @endif
            </div>
            <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $lesson->title }}</h2>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2" aria-label="Reading font size">
                    <button class="action px-3" type="button" aria-label="Decrease text size" x-on:click="size--" x-bind:disabled="size <= 15">A−</button>
                    <button class="action px-3" type="button" aria-label="Increase text size" x-on:click="size++" x-bind:disabled="size >= 23">A+</button>
                </div>
                <label class="text-sm">Reading width
                    <select class="field" x-model="width"><option value="auto">Auto</option><option value="narrow">Narrow</option><option value="wide">Wide</option></select>
                </label>
                <x-bookmark :lesson="$lesson" />
                <a class="text-link" href="{{route('daily.show')}}">Return to today’s session</a>
                <a class="text-link" href="{{ route('notes.create', ['lesson' => $lesson->slug]) }}" wire:navigate><flux:icon.pencil-square class="size-4" />Add note</a>
                <a class="text-link" href="{{ route('notes', ['q' => $lesson->title]) }}" wire:navigate>Lesson notes</a>
            </div>
            @if ($guide)
                <x-study-help :slug="$lesson->slug" :guide="$guide"/>
                @include('course.reader')
            @else
                <div class="lesson-body">
                    {!! Str::markdown($lesson->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                </div>
            @endif
            <div id="complete" class="mt-7 flex flex-wrap items-center gap-3 border-t border-slate-200 pt-6 dark:border-white/10">
                @if ($mastered || $lesson->isComplete())
                <form method="POST" action="{{ route('lessons.progress', ['lesson' => $lesson->slug]) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="completed" value="{{ $lesson->isComplete() ? 0 : 1 }}">
                    <button type="submit" class="{{ $lesson->isComplete() ? 'action' : 'primary' }}">
                        <flux:icon :name="$lesson->isComplete() ? 'arrow-path' : 'check-circle'" class="size-5" />
                        {{ $lesson->isComplete() ? 'Reopen lesson' : 'Mark as complete' }}
                    </button>
                </form>
                @else
                    <p class="text-sm font-medium">Pass the knowledge check with 80% or more to mark this lesson complete. Retakes are unlimited.</p>
                @endif
                @if ($activity = $lesson->assessment)
                    <a class="action" href="{{ route('activities.show', ['assessment' => $activity->slug]) }}" wire:navigate>
                        {{ $guide ? 'Take knowledge check' : $activity->title }} <flux:icon.arrow-right class="size-4" />
                    </a>
                @endif
            </div>
            @foreach ($lesson->exams as $exam)
                <a class="action mt-3 w-full" href="{{ route('activities.show', ['assessment' => $exam->slug]) }}" wire:navigate>
                    {{ $exam->title }} · Take exam
                </a>
            @endforeach
        </article>
        <p class="muted text-sm">Use Alt + Shift + Left or Right to move between lessons.</p>
        <nav data-lesson-navigation class="flex justify-between gap-3" aria-label="Lesson navigation">
            @if ($previous)
                <a class="text-link" href="{{ route('lessons.show', ['lesson' => $previous->slug]) }}" wire:navigate><flux:icon.arrow-left class="size-4" />Previous lesson</a>
            @endif
            <a class="text-link ml-auto" href="{{ $next ? route('lessons.show', ['lesson' => $next->slug]) : route('roadmap') }}" wire:navigate>
                {{ $next ? 'Next lesson' : 'View roadmap' }}<flux:icon.arrow-right class="size-4" />
            </a>
        </nav>
    </div>
</x-layouts::app>
