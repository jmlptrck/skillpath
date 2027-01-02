<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property array<string,string>|null $decisions */
class CodingReview extends Model
{
    protected $fillable = ['ticket', 'team_id', 'reviewer_id'];

    protected function casts(): array
    {
        return ['decisions' => 'array', 'finalized_at' => 'immutable_datetime', 'score' => 'integer'];
    }

    /** @return BelongsTo<CodingCheck,$this> */
    public function check(): BelongsTo
    {
        return $this->belongsTo(CodingCheck::class, 'coding_check_id');
    }
}
