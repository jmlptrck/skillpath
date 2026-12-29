<?php

namespace App\Http\Controllers;

use App\Learning\CourseCatalog;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LaravelToolkitController extends Controller
{
    public function __invoke(Request $request, CourseCatalog $catalog): View
    {
        $request->validate([
            'section' => ['sometimes', 'in:projects,debugging,reference'],
            'q' => ['nullable', 'string', 'max:100'],
            'saved' => ['sometimes', 'boolean'],
        ]);
        $section = $request->input('section', 'projects');
        $query = trim((string) $request->input('q'));
        $lessons = Lesson::query()->whereRelation('learningPath', 'slug', 'laravel')
            ->where('course', true)->orderBy('position')->get()->keyBy('slug');
        $saved = $request->user()->bookmarks()->whereNotNull('lesson_id')->pluck('lesson_id')->flip();
        $entries = match ($section) {
            'projects' => collect($catalog->projects()),
            'debugging' => collect($catalog->debugging()),
            default => $lessons->filter(fn (Lesson $lesson) => ! $request->boolean('saved') || $saved->has($lesson->id))
                ->map(function (Lesson $lesson) use ($catalog) {
                    $unit = $catalog->lesson($lesson->slug);

                    return [
                        'lesson' => $lesson->slug, 'title' => $unit['title'], 'terms' => $unit['terms'],
                        'syntax' => $unit['syntax'], 'example' => $unit['examples'][0], 'tip' => $unit['tip'],
                    ];
                }),
        };
        if ($query !== '') {
            $entries = $entries->filter(fn ($entry) => Str::contains(implode(' ', Arr::flatten($entry)), $query, true));
        }

        return view('course.laravel-toolkit', compact('entries', 'lessons', 'section', 'query', 'saved'));
    }
}
