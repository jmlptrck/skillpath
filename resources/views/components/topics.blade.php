@props(['topics'])
<ul class="mt-3 space-y-4">
    @foreach ($topics as $topic => $row)
        <li>
            <div class="mb-2 flex items-center justify-between text-sm font-semibold">
                <span>{{ $topic }}</span><span>{{ round($row['percent'], 1) }}% · {{ $row['correct'] }}/{{ $row['total'] }}</span>
            </div>
            <x-meter :value="$row['correct']" :max="$row['total']" :label="$topic" />
            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1">
                <a class="text-link text-xs" href="{{ route('lessons.show', ['lesson' => $row['lesson']->slug]) }}" wire:navigate>{{ $row['lesson']->title }}</a>
                <a class="text-link text-xs" href="{{ route('activities.show', ['assessment' => $row['activity']->slug]) }}" wire:navigate>Practice: {{ $row['activity']->title }}</a>
            </div>
        </li>
    @endforeach
</ul>
