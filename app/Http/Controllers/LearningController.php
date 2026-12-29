<?php

namespace App\Http\Controllers;

use App\Learning\CourseCatalog;
use App\Learning\LearningRewards;
use App\Learning\Performance;
use App\Learning\StudyHistory;
use App\Models\LearningPath;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LearningController extends Controller
{
    public function dashboard(Request $request, StudyHistory $history, LearningRewards $rewards, Performance $performance): View
    {
        $learner = $request->user();
        $paths = $this->curriculum();
        $lessons = $paths->flatMap(fn (LearningPath $path) => $path->lessons);
        $remaining = $lessons->reject(fn (Lesson $lesson) => $lesson->isComplete());
        $recent = $lessons->whereNotNull('completed_at')->sortByDesc('completed_at')->first();
        $available = $learner->free_study ? $remaining : $remaining->unique('learning_path_id');
        $upNext = $available->sortBy(fn (Lesson $lesson) => $lesson->learning_path_id !== $recent?->learning_path_id);
        $attempts = $learner->attempts()->whereNull('retry_of')->latest('id');
        $resume = $learner->progress()->with('lesson')->whereNotNull('opened_at')->whereNull('completed_at')
            ->latest('opened_at')->latest('id')->first()?->lesson;
        if ($resume && $resume->prerequisite($learner)) {
            $resume = null;
        }
        $badges = $rewards->badges($learner);
        $topics = $performance->topics($learner);

        return view('dashboard', [
            'paths' => $paths,
            'resume' => $resume,
            'study' => $history->summary($history->days($learner)),
            'xp' => $learner->rewards()->sum('points'),
            'recent' => $performance->recent($learner),
            'earned' => $badges->whereNotNull('earned')->sortByDesc('earned')->take(3),
            'milestones' => $badges->whereNull('earned')->sortByDesc(fn ($badge) => $badge['value'] / $badge['target'])->take(2),
            'weak' => $topics->where('percent', '<', 80)->take(3),
            'total' => $lessons->count(),
            'completed' => $lessons->count() - $remaining->count(),
            'upNext' => $upNext->take(3),
            'quiz' => (clone $attempts)->whereRelation('assessment', 'type', 'quiz')->first(),
            'practice' => $attempts->whereRelation('assessment', 'type', 'practice')->first(),
        ]);
    }

    public function roadmap(): View
    {
        return view('roadmap', ['paths' => $this->curriculum()]);
    }

    public function path(string $currentTeam, LearningPath $path): View
    {
        return view('roadmap', ['paths' => $this->curriculum($path), 'selected' => $path]);
    }

    public function lesson(Request $request, string $currentTeam, Lesson $lesson): View
    {
        $learner = $request->user();
        if ($required = $lesson->prerequisite($learner)) {
            return view('locked', compact('lesson', 'required'));
        }
        $path = $this->curriculum($lesson->learningPath)->firstOrFail();
        $lessons = $path->lessons->where('course', $lesson->course);

        return view('lesson', [
            'guide' => $lesson->course ? (new CourseCatalog($path->slug))->lesson($lesson->slug) : null,
            'mastered' => $lesson->masteredBy($learner),
            'submissions' => $learner->submissions()->whereBelongsTo($lesson)->get()->keyBy('task'),
            'position' => $learner->progress()->whereBelongsTo($lesson)->value('position') ?? 0,
            'path' => $path,
            'lesson' => $lessons->findOrFail($lesson->id),
            'next' => $lessons->firstWhere('position', '>', $lesson->position),
            'previous' => $lessons->where('position', '<', $lesson->position)->last(),
        ]);
    }

    public function chart(Request $request, string $currentTeam, Lesson $lesson): BinaryFileResponse
    {
        abort_unless($lesson->course && $lesson->learningPath->slug === 'python', 404);
        abort_if($lesson->prerequisite($request->user()) !== null, 403);
        $catalog = new CourseCatalog('python');
        $file = $catalog->chartPath($lesson->module->number, $lesson->slug);
        abort_unless($file && is_file($file), 404);

        return response()->file($file, [
            'Content-Type' => str_ends_with($file, '.html') ? 'text/html; charset=UTF-8' : 'image/png',
            'Content-Security-Policy' => "sandbox allow-scripts; default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src data: blob:; frame-ancestors 'self'",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function material(Request $request, string $currentTeam, Lesson $lesson, string $file): BinaryFileResponse
    {
        abort_unless($lesson->course && $lesson->learningPath->slug === 'python', 404);
        abort_if($lesson->prerequisite($request->user()) !== null, 403);
        $files = (new CourseCatalog('python'))->downloads($lesson->module->number);
        abort_unless(isset($files[$file]), 404);

        return response()->download($files[$file]);
    }

    public function progress(Request $request, string $currentTeam, Lesson $lesson): RedirectResponse
    {
        $request->validate(['completed' => ['required', 'boolean']]);
        $learner = $request->user();
        abort_if($lesson->prerequisite($learner) !== null, 403);
        if ($request->boolean('completed') && ! $lesson->masteredBy($learner)) {
            return back()->withErrors(['completed' => 'Pass the lesson knowledge check with 80% before marking it complete.']);
        }
        $progress = DB::transaction(function () use ($learner, $lesson, $request) {
            $record = $learner->progress()->firstOrCreate(['lesson_id' => $lesson->id]);
            $record->completed_at = $request->boolean('completed') ? ($record->completed_at ?? now()) : null;
            $record->position = $record->completed_at ? 100 : 0;
            $record->save();
            if ($record->completed_at) {
                app(LearningRewards::class)->lesson($learner, $lesson, $record->completed_at);
            }

            return $record;
        });

        return to_route('lessons.show', ['lesson' => $lesson->slug])
            ->with('status', $progress->completed_at ? 'Lesson complete! Your progress is saved.' : 'Lesson reopened.');
    }

    public function submitExercise(Request $request, string $currentTeam, Lesson $lesson, string $task): RedirectResponse
    {
        $user = $request->user();
        $catalog = new CourseCatalog($lesson->learningPath->slug);
        abort_unless($lesson->course && isset($catalog->lesson($lesson->slug)['tasks'][$task]), 404);
        abort_if($lesson->prerequisite($user) !== null, 403);
        $request->validate(['source' => ['required', 'string', 'max:12000'], 'verified' => ['sometimes', 'boolean']]);
        $user->submissions()->updateOrCreate(['lesson_id' => $lesson->id, 'task' => $task], [
            'source' => $request->input('source'),
            'verified' => $request->boolean('verified'),
        ]);

        return redirect(route('lessons.show', ['lesson' => $lesson->slug]).'#exercise-'.$task)
            ->with('saved_task', $task);
    }

    /** @return Collection<int, LearningPath> */
    private function curriculum(?LearningPath $path = null): Collection
    {
        return LearningPath::query()
            ->when($path, fn ($query) => $query->whereKey($path->id))
            ->with([
                'lessons' => fn ($query) => $query->withMax([
                    'progress as completed_at' => fn ($progress) => $progress->where('user_id', auth()->id()),
                ], 'completed_at'),
                'lessons.assessment:id,lesson_id,slug,title,type',
                'lessons.exams:id,lesson_id,slug,title,scope',
                'lessons.module',
            ])
            ->orderBy('id')
            ->get();
    }
}
