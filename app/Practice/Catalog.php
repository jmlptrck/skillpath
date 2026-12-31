<?php

namespace App\Practice;

use App\Models\PracticeRun;
use Illuminate\Support\Facades\File;

class Catalog
{
    /** @return array<string,array<string,mixed>> */
    public function all(): array
    {
        return File::json(resource_path('practice/catalog.json'), JSON_THROW_ON_ERROR);
    }

    /** @return array<string,mixed> */
    public function find(string $id): array
    {
        return $this->all()[$id] ?? abort(404);
    }

    public function directory(PracticeRun $run): string
    {
        return resource_path('practice/published/'.$run->activity.'/'.$run->version);
    }

    /** @return array<string,mixed> */
    public function brief(PracticeRun $run): array
    {
        $directory = $this->directory($run);
        $brief = File::json($directory.'/brief.json', JSON_THROW_ON_ERROR);
        if ($run->submitted_at) {
            $previews = File::json($directory.'/steps.json', JSON_THROW_ON_ERROR);
            foreach ($previews['steps'] as $i => $snapshot) {
                $brief['tasks'][$i]['frame'] = $previews['snapshots'][$snapshot];
            }
        }

        return $brief;
    }
}
