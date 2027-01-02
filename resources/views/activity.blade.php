<x-layouts::app :title="$assessment->type === 'quiz' ? 'Knowledge quiz' : 'Practice lab'">
    <div class="mx-auto mb-4 max-w-3xl space-y-4">
        <x-study-tracker />
        @if($assessment->scope==='lesson' && $assessment->lesson->course)
            <x-study-help :slug="$assessment->lesson->slug"/>
        @endif
        <a class="text-link" href="{{ route('coding.show',['kind'=>'quiz','ref'=>$assessment->slug,'task'=>'scratch']) }}" target="_blank" rel="noopener">Open coding scratchpad ↗</a>
        <x-bookmark :assessment="$assessment" />
    </div>
    <livewire:knowledge-check :assessment="$assessment" />
</x-layouts::app>
