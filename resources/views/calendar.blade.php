<x-layouts::app title="Study calendar">
    @php
        $goal = auth()->user()->goal_minutes;
    @endphp
    <div class="grid gap-5 lg:grid-cols-2">
        <section class="card space-y-4">
            <h2 class="heading">Today's goal</h2>
            <p><strong class="text-2xl">{{ intdiv($study['today'], 60) }}m {{ $study['today'] % 60 }}s</strong> of {{ $goal }} minutes</p>
            <x-meter label="Daily progress" :value="$study['today']" :max="$goal * 60" tone="teal" />
            <form class="flex flex-wrap items-end gap-3" action="{{ route('study.preferences') }}" method="POST" x-data="{ choice: '{{ in_array($goal, [15,30,60,120]) ? $goal : 'custom' }}' }">
                @csrf
                @method('PUT')
                <label class="grid gap-2 text-sm font-semibold">Daily target
                    <select class="field" x-model="choice" x-bind:name="choice === 'custom' ? null : 'goal_minutes'">
                        @foreach ([15,30,60,120] as $preset)
                            <option value="{{ $preset }}">{{ $preset }} minutes</option>
                        @endforeach
                        <option value="custom">Custom</option>
                    </select>
                </label>
                <label class="grid gap-2 text-sm font-semibold" x-show="choice === 'custom'">Minutes
                    <input class="field w-28" type="number" name="goal_minutes" x-bind:disabled="choice !== 'custom'" value="{{ $goal }}" min="1" max="1440" required />
                </label>
                <button class="primary">Save goal</button>
            </form>
            <p class="muted text-xs leading-5">Manila time. Study time pauses when you leave a lesson, assessment or note editor, switch tabs or stay idle for 60 seconds.</p>
        </section>
        <section class="card">
            <h2 class="heading">Study streaks</h2>
            <div class="my-6 grid grid-cols-3 gap-3">
                @foreach (['Current' => 'current', 'Longest' => 'longest', 'Active days' => 'total'] as $label => $key)
                    <div class="rounded-xl bg-indigo-50 p-3 dark:bg-indigo-400/10">
                        <p class="text-2xl font-extrabold text-accent-content">{{ $study[$key] }}</p>
                        <p class="mt-1 text-xs font-semibold">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
            <p class="muted text-sm leading-6">Study, finish a lesson or submit an answer each day to keep your streak. Yesterday's streak stays active through today.</p>
        </section>
        <section class="card min-w-0 lg:col-span-2">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h2 class="heading">Learning activity · 26 weeks</h2>
                <p class="muted text-xs">Darker tiles mean more active minutes</p>
            </div>
            <div class="overflow-auto">
                <div class="grid min-w-[480px] grid-flow-col grid-rows-7 gap-1" style="grid-template-columns:repeat(26,1fr)">
                    @for ($offset = 0; $offset < 182; $offset++)
                        @php
                            $date = $today->startOfWeek(1)->subWeeks(25)->addDays($offset);
                            $key = $date->toDateString();
                            $seconds = $days->get($key, 0);
                            $shade = match (true) {
                                $date->gt($today) => 'invisible',
                                !$days->has($key) => 'bg-slate-100 dark:bg-white/10',
                                $seconds < 900 => 'bg-violet-200',
                                $seconds < 1800 => 'bg-violet-400',
                                $seconds < 3600 => 'bg-violet-600',
                                default => 'bg-violet-900',
                            };
                            $tooltip = $key.($days->has($key) ? ' · Active · '.intdiv($seconds,60).'m '.($seconds % 60).'s' : ' · No study');
                        @endphp
                        <a class="h-4 rounded-sm hover:ring-2 hover:ring-violet-400 {{ $shade }}" title="{{ $tooltip }}" aria-label="{{ $tooltip }}"
                            href="{{ route('calendar', ['month' => $date->format('Y-m')]) }}#{{ $days->has($key) ? 'day-'.$key : 'month' }}"></a>
                    @endfor
                </div>
            </div>
        </section>
        <section class="card" id="month">
            <div class="mb-5 flex items-center justify-between">
                <a class="action" aria-label="Previous month" href="{{ route('calendar', ['month' => $month->subMonth()->format('Y-m')]) }}#month"><flux:icon.chevron-left class="size-4" /></a>
                <h2 class="heading">{{ $month->format('F Y') }}</h2>
                <a class="action" aria-label="Next month" href="{{ route('calendar', ['month' => $month->addMonth()->format('Y-m')]) }}#month"><flux:icon.chevron-right class="size-4" /></a>
            </div>
            <div class="grid grid-cols-7 gap-1 text-center text-sm">
                @foreach (['Mo','Tu','We','Th','Fr','Sa','Su'] as $header)
                    <span class="muted mb-2 text-xs font-bold">{{ $header }}</span>
                @endforeach
                @for ($blank = 1; $blank < $month->dayOfWeekIso; $blank++) <span></span> @endfor
                @for ($number = 1; $number <= $month->daysInMonth; $number++)
                    @php($date = $month->day($number)->toDateString())
                    @if ($days->has($date))
                        <a href="#day-{{ $date }}" class="rounded-lg bg-accent py-2 font-bold text-white">{{ $number }}</a>
                    @else
                        <span @class(['py-2', 'rounded-lg ring-1 ring-indigo-500' => $date === $today->toDateString()])>{{ $number }}</span>
                    @endif
                @endfor
            </div>
            <a href="{{ route('calendar') }}" class="text-link mt-4" wire:navigate>Current month</a>
        </section>
        <section class="card">
            <h2 class="heading">Daily history</h2>
            @forelse ($days->filter(fn ($seconds, $day) => str_starts_with($day, $month->format('Y-m')))->reverse() as $day => $seconds)
                <div id="day-{{ $day }}" class="mt-3 space-y-1 rounded-xl p-3 text-sm target:bg-indigo-50 dark:target:bg-indigo-500/15">
                    <p class="flex justify-between font-bold">{{ $day }} <span>{{ intdiv($seconds,60) }}m {{ $seconds % 60 }}s</span></p>
                    @foreach ($rewards->get($day, []) as $reward)
                        <p class="muted">{{ $reward->label }} · +{{ $reward->points }} XP</p>
                    @endforeach
                    @foreach ($attempts->get($day, []) as $attempt)
                        <p class="muted">{{ $attempt->retry_of ? 'Retry · ' : '' }}{{ $attempt->assessment->title }} · {{ $attempt->score }}/{{ $attempt->total }}</p>
                    @endforeach
                </div>
            @empty
                <p class="empty mt-4">No learning recorded this month.</p>
            @endforelse
        </section>
    </div>
</x-layouts::app>
