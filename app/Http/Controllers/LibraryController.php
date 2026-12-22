<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\LearningPath;
use App\Models\Lesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LibraryController extends Controller
{
    public function search(Request $request): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'path' => ['nullable', 'string', 'exists:learning_paths,slug'],
            'difficulty' => ['nullable', Rule::in(['Beginner', 'Intermediate', 'Advanced'])],
        ]);
        $terms = str($data['q'] ?? '')->lower()->squish()->explode(' ')->filter();
        $lessons = Lesson::with(['learningPath', 'module', 'assessment'])
            ->when($data['path'] ?? null, fn ($query, $slug) => $query->whereRelation('learningPath', 'slug', $slug))
            ->when($data['difficulty'] ?? null, fn ($query, $difficulty) => $query->where('difficulty', $difficulty))
            ->orderBy('learning_path_id')->orderBy('position')->get()
            ->filter(function (Lesson $lesson) use ($terms) {
                $text = str(implode(' ', [
                    $lesson->title, $lesson->topic, $lesson->keywords, $lesson->module?->title,
                    $lesson->learningPath->title, $lesson->body, $lesson->assessment?->title,
                ]))->lower();

                return $terms->every(fn ($term) => $text->contains($term));
            })->sortByDesc(fn ($lesson) => $terms->filter(fn ($term) => str($lesson->title.' '.$lesson->topic)->lower()->contains($term))->count());

        return view('search', ['lessons' => $lessons, 'paths' => LearningPath::all()]);
    }

    public function notes(Request $request): View
    {
        $search = $request->validate(['q' => ['nullable', 'string', 'max:150']])['q'] ?? '';
        $notes = $request->user()->notes()->with('lesson.learningPath')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->whereLike('body', '%'.$search.'%')->orWhereHas('lesson', fn ($lesson) => $lesson->whereLike('title', '%'.$search.'%'));
            }))->latest('updated_at')->paginate(10)->withQueryString();

        return view('notes', ['notes' => $notes, 'lessons' => Lesson::orderBy('title')->get()]);
    }

    public function edit(Request $request, string $currentTeam, int $note): View
    {
        $record = $request->user()->notes()->findOrFail($note);

        return view('editor', ['lesson' => $record->lesson, 'note' => $record]);
    }

    public function create(Request $request, string $currentTeam, Lesson $lesson): View
    {
        if ($required = $lesson->prerequisite($request->user())) {
            return view('locked', compact('lesson', 'required'));
        }

        return view('editor', compact('lesson'));
    }

    public function remove(Request $request, string $currentTeam, int $note): RedirectResponse
    {
        $request->user()->notes()->findOrFail($note)->delete();

        return back()->with('status', 'Note deleted.');
    }

    public function bookmarks(Request $request): View
    {
        $path = $request->validate(['path' => ['nullable', 'string', 'exists:learning_paths,slug']])['path'] ?? null;
        $bookmarks = $request->user()->bookmarks()->with(['lesson.learningPath', 'assessment.lesson.learningPath'])
            ->when($path, fn ($query) => $query->where(function ($query) use ($path) {
                $query->whereRelation('lesson.learningPath', 'slug', $path)
                    ->orWhereRelation('assessment.lesson.learningPath', 'slug', $path);
            }))->latest('id')->get();

        return view('bookmarks', ['bookmarks' => $bookmarks, 'paths' => LearningPath::all()]);
    }

    public function bookmark(Request $request, string $currentTeam, string $kind, int $id): RedirectResponse
    {
        $request->validate(['saved' => ['required', 'boolean']]);
        $model = $kind === 'lesson' ? Lesson::class : Assessment::class;
        $model::findOrFail($id);
        $target = [$kind.'_id' => $id];
        $bookmarks = $request->user()->bookmarks();
        if ($request->boolean('saved')) {
            $bookmarks->firstOrCreate($target);
        } else {
            $bookmarks->where($target)->delete();
        }

        return back()->with('status', $request->boolean('saved') ? 'Bookmark saved.' : 'Bookmark removed.');
    }
}
