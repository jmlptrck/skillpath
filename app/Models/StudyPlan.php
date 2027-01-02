<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string,mixed> $settings
 * @property array<string,string> $deferred
 */
class StudyPlan extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return ['settings' => 'array', 'deferred' => 'array', 'paused' => 'boolean'];
    }

    /** @return BelongsTo<User,$this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
