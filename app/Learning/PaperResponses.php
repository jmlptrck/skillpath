<?php

namespace App\Learning;

use App\Models\Assessment;
use App\Models\FinalSitting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaperResponses
{
    /**
     * @param  array<int,string>  $answers
     * @param  list<int>  $flags
     */
    public static function record(FinalSitting $exam, array $answers, array $flags, bool $finish, int $revision): void
    {
        $updates = ['answers' => json_encode($answers, JSON_THROW_ON_ERROR), 'flags' => json_encode($flags, JSON_THROW_ON_ERROR), 'revision' => $revision + 1];
        if ($finish) {
            $correct = 0;
            foreach ($exam->paper as $i => $q) {
                if (isset($answers[$i]) && Assessment::correct($q, $answers[$i])) {
                    $correct++;
                }
            }
            $updates += ['active' => null, 'score' => $correct * 2, 'submitted_at' => $exam->deadline?->isPast() ? $exam->deadline : now()];
        }
        abort_unless( $exam->newQuery()->whereKey($exam->id)->whereNull('submitted_at')->where('revision', $revision)->update($updates) === 1, 409, 'This attempt changed in another tab. Reload to see the saved answers.');
    }

    public static function save(Request $request, FinalSitting $exam): JsonResponse
    {
        $data = $request->validate(['revision' => 'required|integer|min:0', 'answers' => 'present|array|max:50', 'answers.*' => 'nullable|string|max:250',
            'flags' => 'present|array|list|max:50', 'flags.*' => 'integer|distinct|between:0,49', 'finish' => 'required|boolean', 'confirmed' => 'accepted_if:finish,true']);
        $answers = [];
        foreach ($data['answers'] as $i => $value) {
            abort_unless(is_int($i) && isset($exam->paper[$i]), 422);
            if ($value === null || $value === '') {
                continue;
            }
            $question = $exam->paper[$i];
            if (isset($question['choices'])) {
                abort_unless(in_array($value, $question['choices'], true), 422);
            }
            $answers[$i] = $value;
        }
        $finish = (bool) $data['finish'];
        abort_if($finish && ! $request->boolean('confirmed'), 422);
        self::record($exam, $answers, array_values(array_map('intval', $data['flags'])), $finish, (int) $data['revision']);

        return response()->json(['revision' => $exam->revision + 1, 'done' => $finish]);
    }
}
