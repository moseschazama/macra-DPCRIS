<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentDevice extends Model
{
    protected $fillable = ['agent_id', 'device_uuid', 'platform', 'label', 'last_seen_at', 'revoked_at'];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Agent, $this> */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }
}
