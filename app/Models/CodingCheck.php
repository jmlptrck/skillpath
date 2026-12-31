<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CodingCheck extends Model
{
    protected $fillable = ['source','output','matched','feedback'];

    protected function casts(): array
    {
        return ['matched'=>'boolean'];
    }

    /** @return BelongsTo<CodingWorkspace,$this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(CodingWorkspace::class,'coding_workspace_id');
    }
}
