<x-layouts::app title="Analytics">
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach (['Lessons complete' => $completed.' / '.$total, 'Activities complete' => $activities, 'Average quiz score' => $average === null ? 'Not taken' : $average.'%', 'Study hours' => round($study['seconds'] / 3600, 2)] as $label => $value)
            <section class="card">
                <p class="muted text-sm font-semibold">{{ $label }}</p>
                <p class="mt-3 text-xl font-extrabold">{{ $value }}</p>
            </section>
        @endforeach
    </div>
    <div class="grid gap-5 lg:grid-cols-2">
        <section class="card space-y-4">
            <h2 class="heading">Overall progress · {{ round(100 * $completed / max(1, $total)) }}%</h2>
            @foreach ($paths as $path)
                <div>
                    <h3 class="mb-1 text-sm font-bold">{{ $path->title }}</h3>
                    <x-path-progress :path="$path" />
                </div>
            @endforeach
        </section>
        <section class="card space-y-4">
            <h2 class="heading">Learning consistency</h2>
            <p><strong class="text-2xl">{{ $study['consistency'] }}</strong> active {{ Str::plural('day', $study['consistency']) }} in the last 30</p>
            <x-meter label="Active days" :value="$study['consistency']" :max="30" tone="teal" />
            <p class="muted text-sm">An active day includes study time, an assessment attempt or a completed lesson. Days use Manila time.</p>
            <a class="text-link" href="{{ route('calendar') }}" wire:navigate>Explore calendar <flux:icon.arrow-right class="size-4" /></a>
        </section>
        <x-report title="Weekly performance · last 7 days" :rows="$weekly" />
        <x-report title="Monthly performance · last 6 months" :rows="$monthly" />
        <section class="card">
            <h2 class="heading">Strongest topics</h2>
            <p class="muted mt-2 text-sm">At least 80% correct, including question retries.</p>
            @if ($topics->where('percent', '>=', 80)->isNotEmpty())
                <x-topics :topics="$topics->where('percent', '>=', 80)->reverse()" />
            @else
                <p class="empty mt-4">No topics above the threshold yet.</p>
            @endif
        </section>
        <section class="card">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="heading">Weakest topics</h2>
                <a class="text-link" href="{{ route('review') }}" wire:navigate>Review mistakes</a>
            </div>
            <p class="muted mt-2 text-sm">Below 80% correct, starting with the lowest score.</p>
            @if ($topics->where('percent', '<', 80)->isNotEmpty())
                <x-topics :topics="$topics->where('percent', '<', 80)" />
            @else
                <p class="empty mt-4">No weak topics detected.</p>
            @endif
        </section>
        <x-report title="Quiz scores · full attempts" :rows="$scores->map(fn ($score, $index) => ['label' => '#'.($index + 1), 'score' => $score])" />
        <section class="card">
            <h2 class="heading">Quiz history</h2>
            <div class="mt-3 max-h-72 divide-y overflow-auto dark:divide-white/10">
                @forelse ($quizzes->reverse() as $index => $attempt)
                    <div class="flex items-center justify-between gap-4 py-3 text-sm">
                        <div>
                            <strong>#{{ $index + 1 }} · {{ $attempt->assessment->title }}</strong>
                            <p class="muted mt-1 text-xs">{{ $attempt->created_at->setTimezone('Asia/Manila')->format('M j, Y · g:i A') }}</p>
                        </div>
                        <span>{{ $attempt->score }}/{{ $attempt->total }}</span>
                    </div>
                @empty
                    <a class="text-link" href="{{ route('activities.show', ['assessment' => 'laravel-basics']) }}" wire:navigate>Take your first quiz</a>
                @endforelse
            </div>
        </section>
    </div>
</x-layouts::app>
