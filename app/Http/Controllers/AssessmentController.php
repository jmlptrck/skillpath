<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AssessmentController extends Controller
{
    public function show(string $currentTeam, Assessment $assessment): View
    {
        $lesson = $assessment->lesson;
        if ($required = $assessment->requiredLesson(auth()->user())) {
            return view('locked', compact('lesson', 'required'));
        }

        return view('activity', compact('assessment'));
    }

    public function history(string $currentTeam, int $attempt): View
    {
        $record = auth()->user()->attempts()->whereNull('retry_of')->whereNotNull('questions')
            ->with('assessment')->findOrFail($attempt);

        return view('attempt', compact('record'));
    }

    public function download(): BinaryFileResponse
    {
        return response()->download(resource_path('datasets/store-sales.csv'), 'store-sales.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
