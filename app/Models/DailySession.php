<?php

namespace App\Models;

use App\Learning\StudyHistory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property list<array<string,mixed>> $blocks
 * @property list<array{0:string,1:?string}> $windows
 */
class DailySession extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return ['blocks' => 'array', 'windows' => 'array'];
    }

    /** @return BelongsTo<User,$this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transition(string $next): void
    {
        $allowed = ['new' => ['active'], 'paused' => ['active', 'ended'], 'active' => ['paused', 'ended'], 'ended' => []];
        abort_unless(in_array($next, $allowed[$this->state], true), 409, 'Session state changed. Reload the page.');
        $windows = $this->windows;
        $now = now()->utc()->toDateTimeString();
        if ($this->state === 'active') {
            $open = array_pop($windows);
            abort_if($open === null, 409, 'Missing start time. Reload the session.');
            $windows[] = [$open[0], $now];
        }
        if ($next === 'active') {
            $windows[] = [$now, null];
        }
        $this->windows = $windows;
        $this->state = $next;
    }

    /** @return array<string,mixed> */
    public function summary(User $user): array
    {
        $cutoff = CarbonImmutable::parse($this->day, StudyHistory::ZONE)->addDay()->utc();
        $windows = $this->windows;
        $events = static function ($query) use ($windows, $cutoff) {
            if (! $windows) {
                $query->whereRaw('1=0');
            }
            foreach ($windows as [$start,$end]) {
                $query->orWhereBetween('created_at', [$start, $end ?? min($cutoff->subSecond(), CarbonImmutable::now('UTC'))]);
            }
        };
        $attempts = $user->attempts()->whereNull('retry_of')->where($events)->get();
        $questions = $attempts->sum('total');
        $correct = $attempts->sum('score');
        $weak = $attempts->filter(fn ($a) => $a->score * 5 < $a->total * 4)->pluck('assessment_id');

        return compact('questions', 'correct') + ['incorrect' => $questions - $correct, 'xp' => $user->rewards()->where($events)->sum('points'),
            'badges' => $user->achievements()->where($events)->pluck('name'), 'weak' => Assessment::whereIn('id', $weak)->pluck('title')];
    }
}
