@props(['path'])

<div class="flex items-center justify-between gap-4 text-sm">
    <span class="muted font-medium">{{ $path->completedCount() }} of {{ $path->lessons->count() }} lessons complete</span>
    <span class="font-bold text-accent-content">{{ $path->percent() }}%</span>
</div>
<div class="mt-2.5 h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10" role="progressbar"
     aria-label="{{ $path->title }}" aria-valuenow="{{ $path->percent() }}" aria-valuemin="0" aria-valuemax="100">
    <div class="h-full rounded-full bg-linear-to-r from-indigo-500 to-violet-500 transition-all duration-500"
         x-data x-init="requestAnimationFrame(() => $el.style.width = '{{ $path->percent() }}%')" style="width: 0%"></div>
</div>
