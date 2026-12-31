<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CodingCheck extends Model
{
    protected $fillable = ['source', 'output', 'matched', 'feedback', 'notes', 'hints', 'submitted', 'generation'];

    public function automaticPoints(): ?int
    {
        $items = json_decode($this->feedback, true, flags: JSON_THROW_ON_ERROR);

        return ! $items ? null : (int) round(60 * count(array_filter($items, fn ($item) => $item['ok'])) / count($items));
    }

    protected function casts(): array
    {
        return ['matched' => 'boolean', 'submitted' => 'boolean'];
    }

    /** @return HasOne<CodingReview,$this> */
    public function review(): HasOne
    {
        return $this->hasOne(CodingReview::class);
    }

    /** @return BelongsTo<CodingWorkspace,$this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(CodingWorkspace::class, 'coding_workspace_id');
    }
}
