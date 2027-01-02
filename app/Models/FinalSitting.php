<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property list<array<string,mixed>> $paper
 * @property array<int,string> $answers
 * @property list<int> $flags
 * @property CarbonImmutable|null $deadline
 * @property CarbonImmutable|null $submitted_at
 */
class FinalSitting extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected $hidden = ['paper'];

    protected function casts(): array
    {
        return ['paper' => 'array', 'answers' => 'array', 'flags' => 'array', 'deadline' => 'immutable_datetime', 'submitted_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User,$this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
