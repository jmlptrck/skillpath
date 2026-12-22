<x-layouts::app title="My Notes">
    <div class="mb-5 flex flex-wrap items-start gap-3">
        <form class="flex min-w-0 grow gap-2">
            <input class="field grow" type="search" name="q" maxlength="150" value="{{ request('q') }}" placeholder="Search notes or lessons" aria-label="Search notes" />
            <button class="primary">Search</button>
        </form>
        <details class="max-w-full">
            <summary class="action">New note</summary>
            <div class="card mt-2 grid gap-3">
                <p class="muted text-sm">Choose a lesson</p>
                @foreach ($lessons as $lesson)
                    <a class="text-link" href="{{ route('notes.create', ['lesson' => $lesson->slug]) }}" wire:navigate>{{ $lesson->title }}</a>
                @endforeach
            </div>
        </details>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($notes as $note)
            <article class="card min-w-0 space-y-4">
                <a class="text-link" href="{{ route('lessons.show', ['lesson' => $note->lesson->slug]) }}" wire:navigate>{{ $note->lesson->title }}</a>
                <x-note-body :body="$note->body" />
                <div class="flex flex-wrap items-center gap-4 border-t pt-4 dark:border-white/10">
                    <span class="muted mr-auto text-xs">{{ $note->updated_at->setTimezone('Asia/Manila')->format('M j, Y · g:i A') }}</span>
                    <a class="text-link" href="{{ route('notes.edit', ['note' => $note->id]) }}" wire:navigate>Edit</a>
                    <form action="{{ route('notes.remove', ['note' => $note->id]) }}" method="POST" onsubmit="return confirm('Delete this note permanently?')">
                        @csrf
                        @method('DELETE')
                        <button class="cursor-pointer text-sm font-semibold text-red-600 dark:text-red-300">Delete</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="empty col-span-full">{{ request('q') ? 'No matching notes. Try a different search.' : 'Choose New note or add a note from any unlocked lesson.' }}</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $notes->links() }}</div>
</x-layouts::app>
