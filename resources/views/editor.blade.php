<x-layouts::app title="My Notes">
    <div class="mx-auto max-w-3xl space-y-5">
        <x-study-tracker />
        <livewire:note-editor :lesson="$lesson" :note="$note ?? null" />
    </div>
</x-layouts::app>
