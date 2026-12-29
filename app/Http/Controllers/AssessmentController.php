<?php

namespace App\Http\Controllers;

use App\Learning\CourseCatalog;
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

    public function ferry(): BinaryFileResponse
    {
        return $this->labDownload(Assessment::whereSlug('py-ferry-lab')->firstOrFail());
    }

    public function laboratory(string $currentTeam, Assessment $assessment): BinaryFileResponse
    {
        return $this->labDownload($assessment);
    }

    private function labDownload(Assessment $assessment): BinaryFileResponse
    {
        $catalog = new CourseCatalog('python');
        abort_unless($assessment->scope === 'lab' && in_array($assessment->slug, $catalog->manifest()['exams'], true), 404);
        abort_if($assessment->requiredLesson(auth()->user()) !== null, 403);

        return response()->download(resource_path('courses/python/materials/'.$catalog->labFile($assessment->slug)));
    }

    public function download(): BinaryFileResponse
    {
        return response()->download(resource_path('datasets/store-sales.csv'), 'store-sales.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
