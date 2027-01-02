<?php

namespace App\Learning;

use App\Models\CodingVisit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StudyHistory
{
    public const ZONE = 'Asia/Manila';

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::ZONE)->startOfDay();
    }

    public function pulse(User $user, int $seconds, bool $practice = false, ?CodingVisit $visit = null): int
    {
        return DB::transaction(function () use ($user, $seconds, $practice, $visit) {
            $learner = User::lockForUpdate()->findOrFail($user->id);
            $now = CarbonImmutable::now();
            $elapsed = $learner->last_pulse_at?->diffInSeconds($now, false) ?? 0;
            $credit = $elapsed > 30 ? 0 : max(0, min($seconds, (int) $elapsed));
            $learner->last_pulse_at = $now;
            $learner->save();

            $today = self::today();
            $current = min($credit, (int) $today->diffInSeconds($now));
            foreach ([$today->subDay()->toDateString() => $credit - $current, $today->toDateString() => $current] as $day => $amount) {
                if ($amount > 0) {
                    $record = $user->studyDays()->firstOrCreate(['day' => $day]);
                    $record->increment('seconds', $amount);
                    $learner->dailySessions()->where('day', $day)->where('state', 'active')->increment('seconds', $amount);
                    if ($practice) {
                        $key = ['user_id' => $user->id, 'day' => $day];
                        DB::table('practice_days')->insertOrIgnore($key);
                        DB::table('practice_days')->where($key)->increment('seconds', $amount);
                    }
                    if ($record->wasRecentlyCreated) {
                        app(LearningRewards::class)->unlock($user);
                    }
                }
            }

            if ($credit > 0 && $visit?->user_id === $user->id) {
                $visit->increment('seconds', $credit);
            }

            return $credit;
        });
    }

    /** @return Collection<string, int> */
    public function days(User $user): Collection
    {
        $days = $user->studyDays()->where('seconds', '>', 0)->pluck('seconds', 'day');
        foreach ([$user->attempts(), $user->rewards()] as $events) {
            foreach ($events->pluck('created_at') as $date) {
                $key = CarbonImmutable::parse($date)->setTimezone(self::ZONE)->toDateString();
                $days->put($key, $days->get($key, 0));
            }
        }

        return $days->sortKeys();
    }

    /**
     * @param  Collection<string, int>  $days
     * @return array{current: int, longest: int, total: int, today: int, seconds: int, consistency: int}
     */
    public function summary(Collection $days): array
    {
        $today = self::today();
        $last = null;
        $run = $longest = 0;
        foreach ($days->keys() as $day) {
            $run = $last?->addDay()->toDateString() === $day ? $run + 1 : 1;
            $last = CarbonImmutable::parse($day, self::ZONE);
            $longest = max($longest, $run);
        }

        return [
            'current' => $last && $last->gte($today->subDay()) ? $run : 0,
            'longest' => $longest,
            'total' => $days->count(),
            'today' => $days->get($today->toDateString(), 0),
            'seconds' => $days->sum(),
            'consistency' => $days->keys()->filter(fn ($day) => $day >= $today->subDays(29)->toDateString())->count(),
        ];
    }
}
