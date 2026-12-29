<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyncBatch extends Model
{
    protected $fillable = [
        'batch_id',
        'agent_id',
        'operator_id',
        'device_uuid',
        'events_received',
        'accepted',
        'duplicates',
        'rejected',
        'received_at',
        'response_summary',
        'ip',
    ];

    protected function casts(): array
    {
        return [
            'events_received' => 'integer',
            'accepted' => 'integer',
            'duplicates' => 'integer',
            'rejected' => 'integer',
            'received_at' => 'datetime',
            'response_summary' => 'array',
        ];
    }

    /** @return BelongsTo<Operator, $this> */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    /** @return BelongsTo<Agent, $this> */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }
}
