<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlertAction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['alert_id', 'actor_type', 'user_id', 'action', 'note', 'metadata', 'created_at'];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ComplianceAlert, $this> */
    public function alert(): BelongsTo
    {
        return $this->belongsTo(ComplianceAlert::class, 'alert_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
