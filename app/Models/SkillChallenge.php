<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property array<string,string>|null $decisions */
class SkillChallenge extends Model
{
    protected $guarded = ['id', 'user_id'];

    protected $hidden = ['brief', 'evidence', 'brief_key', 'evidence_key'];

    protected function casts(): array
    {
        return ['started_at' => 'immutable_datetime', 'submitted_at' => 'immutable_datetime', 'closed_at' => 'immutable_datetime', 'assisted' => 'boolean', 'decisions' => 'array'];
    }

    /** @return BelongsTo<User,$this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public const CRITERIA = [
        'workflow' => 'Demonstrated a working solution to the brief',
        'method' => 'Explained the design or method and a credible alternative',
        'test' => 'Reproduced the expected result and handled an edge case',
        'business' => 'Connected the evidence to a business decision and its limits',
        'independent' => 'I observed the unassisted first attempt and a successful live change the learner had never seen',
    ];

    /** @return array<string,bool> */
    public function proof(): array
    {
        $workflow = ($this->decisions['workflow'] ?? null) === 'yes';
        $method = ($this->decisions['method'] ?? null) === 'yes';
        $business = ($this->decisions['business'] ?? null) === 'yes';
        $pass = $workflow && $method && ($this->decisions['test'] ?? null) === 'yes'
            && ($this->skill !== 'Business interpretation' || $business);
        $fresh = $pass && $this->assisted === false && ($this->decisions['independent'] ?? null) === 'yes';

        return compact('workflow', 'method', 'business', 'pass', 'fresh');
    }
}
