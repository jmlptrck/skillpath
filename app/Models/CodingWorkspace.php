<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CodingWorkspace extends Model
{
    protected $guarded = ['id','user_id'];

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
