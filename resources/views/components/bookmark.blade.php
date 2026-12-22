@props(['lesson' => null, 'assessment' => null, 'saved' => null])
@php
    $kind = $assessment ? 'assessment' : 'lesson';
    $id = ($assessment ?? $lesson)->id;
    $saved ??= auth()->user()->bookmarks()->where($kind.'_id', $id)->exists();
@endphp
<form method="POST" action="{{ route('bookmarks.save', compact('kind', 'id')) }}">
    @csrf
    @method('PUT')
    <button class="action" name="saved" value="{{ $saved ? 0 : 1 }}" aria-pressed="{{ $saved ? 'true' : 'false' }}">
        <flux:icon.bookmark :variant="$saved ? 'solid' : 'outline'" class="size-4" />{{ $saved ? 'Remove bookmark' : 'Bookmark' }}
    </button>
</form>
