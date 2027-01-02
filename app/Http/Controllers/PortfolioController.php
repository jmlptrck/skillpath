<?php

namespace App\Http\Controllers;

use App\Learning\CourseCatalog;
use App\Learning\SkillMatrix;
use App\Models\Assessment;
use App\Models\Lesson;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortfolioController extends Controller
{
    public function skills(Request $request, SkillMatrix $matrix): View
    {
        return view('personal.skills', ['rows' => $matrix->rows($request->user())]);
    }

    private const CATEGORIES = ['Laravel Projects', 'Python Projects', 'Data Cleaning Projects', 'Data Visualization Projects', 'Machine Learning Projects', 'Business Analytics Reports', 'Integrated Projects'];

    private const SKILLS = [
        'HTML' => ['html-basics'], 'CSS' => ['css-tailwind'], 'JavaScript' => ['javascript-fundamentals'], 'PHP' => ['php-fundamentals', 'php-objects'],
        'SQL' => ['sql-data'], 'Laravel' => ['laravel-foundations', 'laravel-routing', 'laravel-blade', 'eloquent', 'inventory-crud', 'laravel-access', 'laravel-apis', 'laravel-release'],
        'Filament' => ['filament-desk'], 'Python' => ['py-fundamentals', 'py-programming'], 'NumPy' => ['py-numpy'], 'Pandas' => ['py-pandas', 'py-integration'],
        'Statistics' => ['py-statistics'], 'Data Cleaning' => ['py-cleaning'], 'Data Visualization' => ['py-visuals'], 'Machine Learning' => ['py-ml', 'py-models'],
        'Clustering' => ['py-clustering'], 'Business Interpretation' => ['py-analytics', 'py-reporting', 'py-advanced'],
    ];

    private const FIELDS = ['description' => 'Project description', 'skills' => 'Skills demonstrated', 'tools' => 'Technologies used', 'reflection' => 'Personal reflection', 'problems' => 'Problems encountered', 'solutions' => 'Solutions implemented', 'lessons' => 'Lessons learned'];

    /** @return array<string,array{int,int}> */
    private function mastery(User $user): array
    {
        $skills = array_fill_keys(array_keys(self::SKILLS), [0, 0]);
        foreach ($user->finalSittings()->whereNotNull('submitted_at')->latest('id')->cursor() as $exam) {
            foreach ($exam->paper as $index => $q) {
                if (isset($seen[$q['id']])) {
                    continue;
                }
                $seen[$q['id']] = true;
                foreach (self::SKILLS as $skill => $modules) {
                    if (! in_array($q['module'], $modules, true)) {
                        continue;
                    }
                    $skills[$skill][1]++;
                    if (isset($exam->answers[$index]) && Assessment::correct($q, $exam->answers[$index])) {
                        $skills[$skill][0]++;
                    }
                }
            }
        }

        return $skills;
    }

    /** @return array<string,array<string,string>> */
    private function certificates(User $user): array
    {
        $certificates = [];
        $earned = $user->achievements()->pluck('name');
        $done = $user->progress()->whereNotNull('completed_at')->pluck('completed_at', 'lesson_id');
        foreach (['laravel', 'python'] as $track) {
            $ids = Lesson::whereRelation('learningPath', 'slug', $track)->where('course', true)->pluck('id');
            $expected = [];
            foreach ((new CourseCatalog($track))->manifest()['modules'] as $module) {
                array_push($expected, ...$module['lessons']);
            }
            if (! $expected || $ids->count() !== count($expected) || $ids->diff($done->keys())->isNotEmpty() || Lesson::whereIn('id', $ids)->whereIn('slug', $expected)->count() !== count($expected)) {
                continue;
            }
            $date = CarbonImmutable::parse($done->only($ids->all())->max(), 'UTC')->timezone('Asia/Manila')->toDateString();
            $relevant = $track === 'laravel' ? ['Laravel Beginner', 'Full-Stack Developer'] : ['Python Beginner', 'Data Cleaning Specialist', 'Business Analyst', 'Dataset Explorer'];
            $certificates[$track] = ['date' => $date, 'id' => 'SP-'.strtoupper(substr(hash('sha256', $user->id.'|'.$track.'|'.$date), 0, 16)), 'lessons' => (string) count($expected), 'achievements' => $earned->intersect($relevant)->implode(' · ')];
        }

        return $certificates;
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('portfolio.index', ['entries' => $user->portfolioEntries()->latest('completed')->latest('id')->get(),
            'skills' => $this->mastery($user), 'certificates' => $this->certificates($user), 'categories' => self::CATEGORIES, 'fields' => self::FIELDS]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:120', 'category' => ['required', Rule::in(self::CATEGORIES)],
            'completed' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Manila')->toDateString(),
            'description' => 'required|string|max:3000', 'skills' => 'required|string|max:500', 'tools' => 'required|string|max:500',
            'reflection' => 'nullable|string|max:3000', 'problems' => 'nullable|string|max:2000', 'solutions' => 'nullable|string|max:2000', 'lessons' => 'nullable|string|max:2000',
            'github' => ['nullable', 'string', 'max:255', 'regex:~\Ahttps://github\.com/[A-Za-z0-9-]+/[A-Za-z0-9_.-]+/?\z~'],
            'screenshot' => 'nullable|file|image|mimes:png,jpg,jpeg|max:2048|dimensions:max_width=3500,max_height=3500',
            'deliverable' => 'nullable|file|max:4096|extensions:txt,csv,py,ipynb,pdf|mimetypes:text/plain,text/csv,application/json,application/pdf,text/x-script.python,text/x-python',
        ]);
        $files = [];
        foreach (['screenshot', 'deliverable'] as $kind) {
            if (! ($upload = $request->file($kind))) {
                continue;
            }
            $ext = $kind === 'screenshot' ? $upload->extension() : strtolower($upload->getClientOriginalExtension());
            $path = $upload->storeAs('portfolio/'.$request->user()->id, bin2hex(random_bytes(20)).'.bin', 'local');
            abort_unless(is_string($path), 500);
            $files[$kind] = compact('path', 'ext');
        }
        $request->user()->portfolioEntries()->create($request->only('title', 'completed', 'category') + ['details' => array_intersect_key($data, self::FIELDS + ['github' => '']), 'files' => $files]);

        return to_route('portfolio.index')->with('status', 'Portfolio entry saved.');
    }

    public function file(Request $request, string $currentTeam, int $entry, string $kind): StreamedResponse
    {
        $file = $request->user()->portfolioEntries()->findOrFail($entry)->files[$kind] ?? abort(404);
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'Content-Security-Policy' => "default-src 'none'; sandbox"];
        if ($kind === 'screenshot') {
            return Storage::disk('local')->response($file['path'], null, $headers + ['Content-Type' => $file['ext'] === 'png' ? 'image/png' : 'image/jpeg']);
        }

        return Storage::disk('local')->download($file['path'], 'project-'.$entry.'.'.$file['ext'], $headers + ['Content-Type' => 'application/octet-stream']);
    }
}
