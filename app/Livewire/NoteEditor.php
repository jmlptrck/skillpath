<?php

namespace App\Livewire;

use App\Models\Lesson;
use App\Models\Note;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class NoteEditor extends Component
{
    public Lesson $lesson;

    #[Locked]
    public ?int $noteId = null;

    public string $body = '';

    public function mount(Lesson $lesson, ?Note $note = null): void
    {
        $this->lesson = $lesson;
        if ($note?->exists) {
            abort_unless($note->user_id === Auth::id() && $note->lesson_id === $lesson->id, 404);
            $this->noteId = $note->id;
            $this->body = $note->body;
        }
    }

    public function updatedBody(): void
    {
        $this->save();
    }

    public function save(): void
    {
        $this->validate(['body' => ['required', 'string', 'max:12000']]);
        $user = Auth::user();
        $notes = $user->notes()->whereBelongsTo($this->lesson);
        if ($this->noteId) {
            $notes->findOrFail($this->noteId)->update(['body' => $this->body]);
        } else {
            abort_if($this->lesson->prerequisite($user) !== null, 403);
            $this->noteId = $user->notes()->create(['lesson_id' => $this->lesson->id, 'body' => $this->body])->id;
        }
    }

    public function render(): View
    {
        return view('livewire.note-editor');
    }
}
