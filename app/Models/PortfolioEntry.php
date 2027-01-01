<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property array<string,array{path:string,ext:string}> $files */
class PortfolioEntry extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return ['details' => 'array', 'files' => 'array'];
    }

    /** @return BelongsTo<User,$this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
