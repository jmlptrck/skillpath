<x-layouts::app :title="$assessment->type === 'quiz' ? 'Knowledge quiz' : 'Practice lab'">
    <div class="mx-auto mb-4 max-w-3xl space-y-4">
        <x-study-tracker />
        <x-bookmark :assessment="$assessment" />
    </div>
    <livewire:knowledge-check :assessment="$assessment" />
</x-layouts::app>
