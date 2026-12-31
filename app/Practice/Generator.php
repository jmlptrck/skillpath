<?php

namespace App\Practice;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;

class Generator
{
    /** @return array<string,mixed> */
    public function spec(): array
    {
        return File::json(resource_path('practice/generator.json'), JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string,mixed>  $data
     * @return array<string,mixed>
     */
    public function configure(array $data): array
    {
        $spec = $this->spec();
        $size = (int) $data['size'];
        $seed = isset($data['seed']) ? (int) $data['seed'] : random_int(0, 2147483647);
        $level = $data['difficulty'];
        if ($level === 'Random') {
            $level = array_keys($spec['levels'])[$seed % count($spec['levels'])];
        }
        $rates = [];
        if ($level !== 'Clean') {
            foreach ($spec['issues'] as $id => $name) {
                $value = ($data['custom'] ?? false) ? ($data['rates'][$id] ?? 0) : (in_array($id, $spec['levels'][$level], true) ? 2 : 0);
                if ($value > 0) {
                    $rates[$id] = (int) $value;
                }
            }
        }
        $count = array_sum(array_map(fn ($rate) => intdiv($rate * $size + 50, 100), $rates));
        if ($count > $size - 2) {
            throw ValidationException::withMessages(['rates' => 'Reduce issue percentages. Each issue uses separate records and two verified examples must remain.']);
        }

        return ['industry' => $data['industry'], 'size' => $size, 'seed' => $seed, 'difficulty' => $level, 'rates' => $rates];
    }

    /**
     * @param  array<string,mixed>  $cfg
     * @return array<string,mixed>
     */
    public function run(array $cfg, string $action, ?string $path = null): array
    {
        $python = config('practice.python');
        if (! is_file($python)) {
            throw ValidationException::withMessages(['generator' => 'Install the Practice Lab Python environment as described in README.md.']);
        }
        try {
            $result = Process::timeout(100)->input(json_encode(compact('cfg', 'action', 'path'), JSON_THROW_ON_ERROR))->run([
                $python, '-I', '-B', '-X', 'utf8', resource_path('practice/generate.py'),
            ])->throw();

            return json_decode($result->output(), true, flags: JSON_THROW_ON_ERROR);
        } catch (\Exception $exception) {
            report($exception);
            throw ValidationException::withMessages(['generator' => 'Generation failed. Check Python and openpyxl, or try a smaller dataset.']);
        }
    }
}
