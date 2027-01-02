<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property list<array<string,string>> $paper
 * @property array<int,string> $answers
 * @property CarbonImmutable|null $deadline
 * @property CarbonImmutable|null $submitted_at
 */
class MockInterview extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected $hidden = ['paper'];

    protected function casts(): array
    {
        return ['paper' => 'array', 'answers' => 'array', 'submitted_at' => 'immutable_datetime', 'deadline' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User,$this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expire(): void
    {
        if (! $this->submitted_at && $this->deadline?->isPast()) {
            $this->newQuery()->whereKey($this->id)->whereNull('submitted_at')->update(['submitted_at' => $this->deadline]);
            $this->refresh();
        }
    }
}
