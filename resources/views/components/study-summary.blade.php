@props(['study', 'xp'])
@php($goal = auth()->user()->goal_minutes)
<div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-5">
    <a class="card col-span-2 space-y-3 p-4 transition hover:border-indigo-300 sm:col-span-1" href="{{ route('calendar') }}" wire:navigate>
        <p class="muted flex items-center gap-2 text-sm font-semibold"><flux:icon.clock class="size-5 text-teal-500" />Daily goal</p>
        <p class="text-xl font-bold">{{ intdiv($study['today'], 60) }} <span class="muted text-sm font-medium">/ {{ $goal }} min</span></p>
        <x-meter label="Daily goal" tone="teal" :value="$study['today']" :max="$goal * 60" />
    </a>
    <a class="card space-y-3 p-4 transition hover:border-indigo-300" href="{{ route('calendar') }}" wire:navigate>
        <p class="muted flex items-center gap-2 text-sm font-semibold"><flux:icon.fire class="size-5 text-orange-500" />Current streak</p>
        <p class="text-xl font-bold">{{ $study['current'] }} {{ Str::plural('day', $study['current']) }}</p>
        <p class="muted text-xs">Best: {{ $study['longest'] }} {{ Str::plural('day', $study['longest']) }}</p>
    </a>
    <a class="card space-y-3 p-4 transition hover:border-indigo-300" href="{{ route('achievements') }}" wire:navigate>
        <p class="muted flex items-center gap-2 text-sm font-semibold"><flux:icon.bolt class="size-5 text-violet-500" />Level {{ intdiv($xp, 100) + 1 }}</p>
        <p class="text-xl font-bold">{{ $xp }} XP <span class="muted text-xs font-medium">{{ 100 - $xp % 100 }} to next</span></p>
        <x-meter label="Level progress" :value="$xp % 100" :max="100" />
    </a>
</div>
