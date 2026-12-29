<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiAction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'action_type',
        'actor',
        'user_id',
        'entity_type',
        'entity_id',
        'rule_version',
        'inputs_hash',
        'output',
        'explanation',
        'human_decision',
        'decided_by_user_id',
        'decided_at',
        'decision_note',
    ];

    protected function casts(): array
    {
        return [
            'output' => 'array',
            'explanation' => 'array',
            'decided_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
