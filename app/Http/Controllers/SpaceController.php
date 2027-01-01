<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SpaceController extends Controller
{
    private function size(string $directory): int
    {
        if (! is_dir($directory) || ! is_readable($directory)) {
            return 0;
        }
        $total = 0;
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::LEAVES_ONLY, \RecursiveIteratorIterator::CATCH_GET_CHILD);
        foreach ($files as $file) {
            if (! $file->isLink() && $file->isFile()) {
                $total += $file->getSize();
            }
        }

        return $total;
    }

    public function index(Request $request): View
    {
        $disk = Storage::disk('local');
        $dir = 'practice/generated/'.$request->user()->id;
        $cached = [];
        foreach ($disk->files($dir) as $file) {
            if (preg_match('/^[a-f0-9]{64}\.zip$/D', basename($file))) {
                $cached[basename($file, '.zip')] = ['bytes' => $disk->size($file), 'time' => $disk->lastModified($file)];
            }
        }
        $db = DB::connection()->getDatabaseName();
        $submissions = $this->size($disk->path('portfolio/'.$request->user()->id));
        foreach ($request->user()->practiceRuns()->whereNotNull('files')->select('files')->cursor() as $run) {
            foreach ($run->files ?? [] as $file) {
                if ($disk->exists($file)) {
                    $submissions += $disk->size($file);
                }
            }
        }
        $sizes = [
            'Database · all accounts' => is_file($db) ? filesize($db) : 0,
            'Installed practice and teaching materials' => $this->size(resource_path('practice/published')) + $this->size(resource_path('courses/python/materials')) + $this->size(resource_path('projects')),
            'My submissions and portfolio files' => $submissions,
            'My disposable dataset downloads' => array_sum(array_column($cached, 'bytes')),
            'Backups · default directory' => $this->size(storage_path('app/backups')),
            'Temporary generator files · all accounts' => $this->size($disk->path('practice/tmp')),
        ];

        return view('space', compact('sizes', 'cached'));
    }

    public function remove(Request $request, string $currentTeam, string $key): RedirectResponse
    {
        $request->validate(['confirm' => 'accepted']);
        abort_unless((bool) preg_match('/^[a-f0-9]{64}$/D', $key), 404);
        $file = 'practice/generated/'.$request->user()->id.'/'.$key.'.zip';
        $disk = Storage::disk('local');
        abort_unless($disk->exists($file), 404);
        abort_unless($disk->delete($file), 500);

        return to_route('space')->with('status', 'Cached download removed. Your saved dataset settings remain available.');
    }
}
