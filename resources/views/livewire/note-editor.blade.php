<div class="space-y-5">
    <form class="card space-y-4" wire:submit="save">
        <a class="text-link" href="{{ route('lessons.show', ['lesson' => $lesson->slug]) }}" wire:navigate>{{ $lesson->title }}</a>
        <label for="note-body" class="heading block">Personal note</label>
        <p class="muted text-sm leading-6">Use **bold**, *italics*, lists or triple backticks around code blocks. Notes save automatically as you type.</p>
        <textarea id="note-body" class="field w-full font-mono leading-6" wire:model.live.debounce.500ms="body" rows="10" maxlength="12000" required></textarea>
        @error('body') <p role="alert" class="text-sm text-red-600 dark:text-red-300">{{ $message }}</p> @enderror
        <div class="flex flex-wrap items-center gap-3">
            <button class="primary" wire:loading.attr="disabled">Save note</button>
            <span class="muted text-sm" role="status">
                <span wire:dirty>Saving…</span>
                @if ($noteId && ! $errors->any()) <span wire:dirty.remove>Saved</span> @endif
            </span>
            <a class="text-link ml-auto" href="{{ route('notes') }}" wire:navigate>All notes</a>
        </div>
    </form>
    @if (filled($body) && ! $errors->any())
        <section class="card">
            <h2 class="eyebrow mb-4">Preview</h2>
            <x-note-body :body="$body" />
        </section>
    @endif
</div>
