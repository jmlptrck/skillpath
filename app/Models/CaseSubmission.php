<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string,string> $responses
 * @property array<string,bool> $checks
 * @property array<string,string> $files
 */
class CaseSubmission extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return ['responses' => 'array', 'checks' => 'array', 'files' => 'array'];
    }

    /** @return BelongsTo<User,$this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
