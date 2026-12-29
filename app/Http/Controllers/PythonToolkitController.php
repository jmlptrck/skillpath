<?php

namespace App\Http\Controllers;

use App\Learning\CourseCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PythonToolkitController extends Controller
{
    public function runtimeCheck(): BinaryFileResponse
    {
        return response()->download(resource_path('courses/python/SkillPath-Colab-check.ipynb'));
    }

    public function show(Request $request): View
    {
        return $this->page($request);
    }

    public function compare(Request $request): View
    {
        return $this->page($request, true);
    }

    private function page(Request $request, bool $submitted = false): View
    {
        $methods = File::json(resource_path('courses/python/methods.json'), JSON_THROW_ON_ERROR);
        $request->validate(['case' => [$submitted ? 'required' : 'sometimes', 'integer', 'between:0,'.(count($methods) - 1)]]);
        $index = $request->integer('case');
        $method = $methods[$index];
        $response = $submitted ? $request->validate([
            'method' => ['required', 'string', Rule::in($method['choices'])],
            'reason' => ['required', 'string', 'min:12', 'max:1000'],
        ]) : null;
        $catalog = new CourseCatalog('python');
        $lessons = [];
        foreach ($catalog->manifest()['modules'] as $module) {
            foreach ($module['lessons'] as $slug) {
                $lessons[] = $catalog->lesson($slug);
            }
        }

        return view('course.toolkit', compact('index', 'method', 'methods', 'response', 'lessons'));
    }
}
