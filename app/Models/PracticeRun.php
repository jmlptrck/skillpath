<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string,mixed>|null $settings
 * @property array<int,int>|null $hints
 * @property CarbonImmutable|null $submitted_at
 * @property CarbonImmutable|null $deadline
 * @property array<string,mixed>|null $draft
 * @property array<string,mixed>|null $feedback
 * @property array<string,string>|null $files
 */
class PracticeRun extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return ['settings' => 'array', 'hints' => 'array', 'draft' => 'array', 'feedback' => 'array', 'files' => 'array', 'submitted_at' => 'immutable_datetime', 'deadline' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User,$this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function passed(): bool
    {
        return $this->score !== null && $this->score >= 80;
    }
}
