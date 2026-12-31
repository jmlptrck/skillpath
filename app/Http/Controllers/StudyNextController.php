<?php

namespace App\Http\Controllers;

use App\Learning\StudyNext;
use App\Models\Assessment;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudyNextController extends Controller
{
    public function __construct(private StudyNext $study) {}

    public function show(Request $request, string $currentTeam, string $track): View
    {
        return view('coding.next', $this->study->plan($request->user(), $track));
    }

    public function weekly(Request $request, string $currentTeam, string $track): View
    {
        $learner = $request->user();
        $plan = $this->study->plan($learner, $track);
        $week = CarbonImmutable::now(config('adaptive.timezone'))->format('o-W');
        $items = [];
        $answers = null;
        $score = 0;
        $pool = array_slice($plan['pool'], 0, 5);
        $quizzes = Assessment::whereIn('id', array_map(fn ($lesson) => $lesson->assessment->id, $pool))->get()->keyBy('id');
        foreach ($pool as $lesson) {
            $quiz = $quizzes->get($lesson->assessment->id);
            $eligible = array_values(array_filter($quiz->questions, static fn ($q) => ! isset($q['choices']) || ! str_contains($q['answer'], ' · ')));
            if (! $eligible) {
                continue;
            }
            $start = crc32($week.'-'.$lesson->slug) % count($eligible);
            $eligible = array_merge(array_slice($eligible, $start), array_slice($eligible, 0, $start));
            foreach ($eligible as $i => $q) {
                $items[] = ['order' => $i, 'question' => $q, 'title' => $lesson->title];
            }
        }
        $items = collect($items)->sortBy('order')->take(5)->values()->all();
        $key = hash('sha256', $week.$track.$learner->id.json_encode(array_column(array_column($items, 'question'), 'prompt')));
        if ($request->isMethod('post')) {
            abort_unless($items && $request->input('set') === $key, 409, 'The review set has changed. Open a fresh weekly review.');
            $data = $request->validate(['answers' => ['required', 'array', 'list', 'size:'.count($items)], 'answers.*' => 'required|string|max:2000']);
            $answers = $data['answers'];
            foreach ($items as $i => $item) {
                $score += (int) Assessment::correct($item['question'], $answers[$i]);
            }
        }

        return view('coding.weekly', compact('items', 'track', 'week', 'key', 'score', 'answers'));
    }
}
