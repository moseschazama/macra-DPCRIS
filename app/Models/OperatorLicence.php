<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperatorLicence extends Model
{
    protected $fillable = [
        'operator_id',
        'licence_no',
        'category',
        'status',
        'issued_at',
        'expires_at',
        'source',
        'external_ref',
        'raw_payload',
        'raw_payload_hash',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'expires_at' => 'date',
            'raw_payload' => 'array',
            'last_synced_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Operator, $this> */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function isValidAt(?CarbonInterface $at = null): bool
    {
        $at = $at ?? now();

        if (! in_array($this->status, ['active', 'valid'], true)) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->endOfDay()->lt($at)) {
            return false;
        }

        return true;
    }
}
