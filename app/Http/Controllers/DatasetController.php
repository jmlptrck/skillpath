<?php

namespace App\Http\Controllers;

use App\Models\PracticeRun;
use App\Practice\Generator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class DatasetController extends Controller
{
    public function __construct(private Generator $generator) {}

    public function index(Request $request): View
    {
        return view('practice.generator', ['spec' => $this->generator->spec(), 'recent' => $request->user()->practiceRuns()->where('mode', 'generator')->latest('id')->limit(5)->get()]);
    }

    public function create(Request $request): RedirectResponse
    {
        $spec = $this->generator->spec();
        $data = $request->validate([
            'industry' => ['required', 'string', Rule::in(array_keys($spec['profiles']))],
            'difficulty' => ['required', 'string', Rule::in([...array_keys($spec['levels']), 'Random'])],
            'size' => 'required|integer|between:50,50000', 'seed' => 'nullable|integer|between:0,2147483647',
            'custom' => 'nullable|boolean', 'rates' => ['nullable', 'array:'.implode(',', array_keys($spec['issues']))],
            'rates.*' => 'nullable|integer|between:0,95',
        ]);

        return $this->store($request, $this->generator->configure($data));
    }

    private function owned(Request $request, int $run): PracticeRun
    {
        return $request->user()->practiceRuns()->where('mode', 'generator')->findOrFail($run);
    }

    public function regenerate(Request $request, string $currentTeam, int $run): RedirectResponse
    {
        $settings = $this->owned($request, $run)->settings['config'];
        $settings['seed'] = random_int(0, 2147483647);

        return $this->store($request, $settings);
    }

    /** @param array<string,mixed> $settings */
    private function store(Request $request, array $settings): RedirectResponse
    {
        $preview = $this->generator->run($settings, 'preview');
        $run = $request->user()->practiceRuns()->create([
            'mode' => 'generator', 'activity' => 'GEN', 'version' => 'v1', 'seed' => $settings['seed'],
            'title' => $settings['industry'].' · '.number_format($settings['size']).' records',
            'topic' => $settings['industry'], 'difficulty' => $settings['difficulty'],
            'settings' => ['config' => $settings, 'brief' => $preview],
        ]);

        return to_route('practice.show', ['run' => $run]);
    }

    public function review(Request $request, string $currentTeam, int $run): RedirectResponse
    {
        $attempt = $this->owned($request, $run);
        abort_if($attempt->submitted_at !== null, 409);
        $draft = $request->validate(['findings' => 'required|string|min:20|max:4000']);
        $attempt->update(['submitted_at' => now(), 'draft' => $draft]);

        return to_route('practice.show', ['run' => $attempt]);
    }

    public function download(Request $request, string $currentTeam, int $run, string $file): BinaryFileResponse|StreamedResponse
    {
        $attempt = $this->owned($request, $run);
        $action = match ($file) {
            'raw_dataset.xlsx' => 'xlsx',
            'reference.zip' => 'reference',
            'learner.zip','raw_dataset.csv','starter_notebook.ipynb','accounts.csv' => 'pack',
            default => abort(404)
        };
        abort_if($action === 'reference' && ! $attempt->submitted_at, 403);
        $disk = Storage::disk('local');
        $key = 'practice/tmp/'.bin2hex(random_bytes(16));
        $disk->makeDirectory('practice/tmp');
        $path = $disk->path($key);
        try {
            $cfg = $attempt->settings['config'];
            $dir = 'practice/generated/'.$request->user()->id;
            $hash = hash('sha256', json_encode([$cfg, $attempt->version, hash_file('sha256', resource_path('practice/generate.py')), hash_file('sha256', resource_path('practice/generator.json'))], JSON_THROW_ON_ERROR));
            $cached = $dir.'/'.$hash.'.zip';
            $limit = config('practice.cache_bytes');
            if ($action === 'pack' && $limit > 0 && $disk->exists($cached)) {
                abort_unless($disk->copy($cached, $key), 500);
            } else {
                $this->generator->run($cfg, $action, $path);
                if ($action === 'pack' && $limit > 0) {
                    $used = array_sum(array_map(fn ($file) => $disk->size($file), $disk->files($dir)));
                    if ($used + filesize($path) <= $limit) {
                        $disk->makeDirectory($dir);
                        $copy = $disk->path($key.'.part');
                        if (copy($path, $copy) && ! is_file($disk->path($cached))) {
                            $disk->move($key.'.part', $cached);
                        }
                        $disk->delete($key.'.part');
                    }
                }
            }
            if (str_ends_with($file, '.zip') || $action === 'xlsx') {
                return response()->download($path, $file, ['Cache-Control' => 'private, no-store'])->deleteFileAfterSend();
            }
            $zip = new ZipArchive;
            abort_unless($zip->open($path) === true, 500);
            $bytes = $zip->getFromName($file);
            $zip->close();
            abort_if($bytes === false, 500);
            $disk->delete($key);

            return response()->streamDownload(static function () use ($bytes) {
                echo $bytes;
            }, $file, ['Cache-Control' => 'private, no-store']);
        } catch (\Throwable $error) {
            $disk->delete($key);
            throw $error;
        }
    }
}
