@props(['lesson' => null, 'position' => 0, 'practice' => null,'visit'=>null])
<div data-study="{{ route('study.pulse') }}" data-token="{{ csrf_token() }}" data-lesson="{{ $lesson?->id }}" data-position="{{ $position }}"
    data-practice="{{ $practice }}" data-visit="{{$visit}}" class="muted flex flex-wrap items-center gap-2 text-xs font-medium">
    <flux:icon.clock class="size-4" />
    <span data-timer>Tracking active study</span>
    @if ($lesson)
        <span class="ml-auto" data-position-label>Reading position: {{ $position }}%</span>
        <div class="h-1.5 w-full overflow-hidden rounded-full bg-indigo-200/50">
            <div data-reading class="h-full bg-accent transition-all" style="width: {{ $position }}%"></div>
        </div>
    @endif
</div>
