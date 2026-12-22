<x-layouts::app title="Achievements">
    <section class="hero mb-6 p-6 sm:p-8">
        <p class="font-semibold text-violet-100">{{ $badges->whereNotNull('earned')->count() }} of {{ $badges->count() }} achievements earned</p>
        <h2 class="my-3 text-3xl font-extrabold">Level {{ intdiv($xp, 100) + 1 }} · {{ $xp }} XP</h2>
        <div class="max-w-md">
            <x-meter label="Level progress" :value="$xp % 100" :max="100" tone="teal" />
            <p class="mt-2 text-sm">{{ 100 - $xp % 100 }} XP to the next level</p>
        </div>
    </section>
    <details class="card mb-5">
        <summary class="cursor-pointer font-semibold">How to earn XP</summary>
        <p class="muted mt-3 text-sm leading-6">Finish a lesson (+10), pass a quiz with at least two thirds correct (+20), or get a perfect quiz score (+30 total). Complete a hands-on activity (+40), dataset (+50), module (+100) or capstone (+500). Non-quiz activities require all answers correct. Each reward is granted once; perfecting a passed quiz adds only the remaining 10 XP. Single-question retries improve your topic accuracy but earn no XP.</p>
    </details>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($badges as $name => $badge)
            <article class="card flex flex-col gap-3">
                <div class="flex items-center justify-between gap-2">
                    <flux:icon :name="$badge['earned'] ? 'trophy' : 'lock-closed'" :class="$badge['earned'] ? 'size-7 text-amber-500' : 'size-6 text-slate-400'" />
                    <span class="text-xs font-semibold text-accent-content">{{ $badge['earned'] ? 'Earned '.$badge['earned']->setTimezone('Asia/Manila')->format('M j, Y') : $badge['value'].' / '.$badge['target'] }}</span>
                </div>
                <h2 class="font-bold">{{ $name }}</h2>
                <p class="muted grow text-sm">{{ $badge['description'] }}</p>
                <x-meter :value="$badge['value']" :max="$badge['target']" :label="$name" :tone="$badge['earned'] ? 'teal' : 'indigo'" />
            </article>
        @endforeach
    </div>
</x-layouts::app>
