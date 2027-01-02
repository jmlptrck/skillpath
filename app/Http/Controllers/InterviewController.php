<?php

namespace App\Http\Controllers;

use App\Learning\CourseCatalog;
use App\Models\Lesson;
use App\Models\MockInterview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InterviewController extends Controller
{
    public const TRACKS = ['web' => 'Junior Web Developer', 'laravel' => 'Junior Laravel Developer', 'data' => 'Junior Data Analyst', 'business' => 'Business Analyst', 'python' => 'Python Developer', 'intern' => 'General IT Internship'];

    public function index(Request $request): View
    {
        return view('interviews.index', ['tracks' => self::TRACKS, 'history' => $request->user()->interviews()->latest('id')->paginate(8)]);
    }

    public function start(Request $request): RedirectResponse
    {
        $data = $request->validate(['track' => ['required', 'string', Rule::in(array_keys(self::TRACKS))], 'mode' => 'required|in:mock,defense',
            'level' => 'required|in:beginner,intermediate,advanced,mixed', 'count' => 'required|integer|between:1,50', 'minutes' => 'required|integer|between:0,180']);
        $bank = File::json(resource_path('interviews/'.$data['track'].'.json'), JSON_THROW_ON_ERROR);
        $paper = array_values(array_filter($bank, fn ($q) => ($data['mode'] === 'mock' || in_array($q['type'], ['Portfolio', 'Project defense'], true)) && ($data['level'] === 'mixed' || $q['difficulty'] === $data['level'])));
        if (count($paper) < $data['count']) {
            throw ValidationException::withMessages(['count' => 'This combination has '.count($paper).' questions. Choose fewer or mix difficulty levels.']);
        }
        shuffle($paper);
        $paper = array_slice($paper, 0, (int) $data['count']);
        $interview = $request->user()->interviews()->create(['track' => $data['track'], 'mode' => $data['mode'], 'paper' => $paper,
            'answers' => [], 'deadline' => $data['minutes'] ? now()->addMinutes((int) $data['minutes']) : null]);

        return to_route('interviews.show', compact('interview'));
    }

    private function own(Request $request, int $id): MockInterview
    {
        $row = $request->user()->interviews()->findOrFail($id);
        $row->expire();

        return $row;
    }

    public function show(Request $request, string $currentTeam, int $interview): View
    {
        $row = $this->own($request, $interview);
        $topics = [];
        if ($row->submitted_at) {
            foreach (Lesson::whereIn('slug', array_column($row->paper, 'lesson'))->with('learningPath:id,slug')->get() as $lesson) {
                $guide = (new CourseCatalog($lesson->learningPath->slug))->lesson($lesson->slug);
                $topics[$lesson->slug] = ['title' => $lesson->title, 'terms' => $guide['terms'], 'discussion' => $guide['discussion']];
            }
        }

        return view('interviews.show', ['interview' => $row, 'role' => self::TRACKS[$row->track], 'topics' => $topics]);
    }

    public function save(Request $request, string $currentTeam, int $interview): JsonResponse|RedirectResponse
    {
        $row = $this->own($request, $interview);
        $data = $request->validate(['revision' => 'required|integer|min:0', 'action' => 'required|in:save,finish,review']);
        $review = $data['action'] === 'review';
        if (! $review && $row->submitted_at && $row->deadline?->isPast()) {
            return $request->expectsJson() ? response()->json(['ended' => true]) : to_route('interviews.show', compact('interview'));
        }
        abort_if($review !== ($row->submitted_at !== null), 409);
        if ($review) {
            $update = $request->validate(['reflection' => 'required|string|min:10|max:4000']);
        } else {
            $count = count($row->paper);
            $answers = $request->validate(['answers' => 'required|array|list|size:'.$count, 'answers.*' => 'nullable|string|max:3000'])['answers'];
            $update = ['answers' => json_encode($answers, JSON_THROW_ON_ERROR)];
            if ($data['action'] === 'finish') {
                $update['submitted_at'] = now();
            }
        }
        $revision = (int) $data['revision'];
        abort_unless($request->user()->interviews()->whereKey($row->id)->where('revision', $revision)
            ->when(! $review, fn ($q) => $q->whereNull('submitted_at'))->update($update + ['revision' => $revision + 1]) === 1, 409, 'This interview has changed. Reload the latest saved copy.');

        return $request->expectsJson() ? response()->json(['revision' => $revision + 1, 'ended' => $data['action'] === 'finish']) : to_route('interviews.show', compact('interview'))->with('status', 'Interview saved.');
    }
}
