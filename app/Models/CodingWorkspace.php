<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonImmutable|null $deadline
 * @property CarbonImmutable|null $submitted_at
 */
class CodingWorkspace extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return ['deadline' => 'immutable_datetime', 'submitted_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User,$this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<CodingCheck,$this> */
    public function checks(): HasMany
    {
        return $this->hasMany(CodingCheck::class);
    }
}
