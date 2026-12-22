@props(['value', 'max', 'label', 'tone' => 'indigo'])
<div class="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-white/10" role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuenow="{{ min($value, $max) }}" aria-valuemax="{{ $max }}">
    <div @class(['h-full rounded-full transition-all duration-500', $tone === 'teal' ? 'bg-teal-500' : 'bg-linear-to-r from-indigo-500 to-violet-500'])
        style="width: {{ min(100, round($value * 100 / max(1, $max), 2)) }}%"></div>
</div>
