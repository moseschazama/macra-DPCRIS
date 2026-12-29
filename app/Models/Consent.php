<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'customer_id',
        'parcel_id',
        'contact_type',
        'channel',
        'purpose',
        'granted',
        'source',
        'granted_at',
        'revoked_at',
        'evidence',
    ];

    protected function casts(): array
    {
        return [
            'granted' => 'boolean',
            'granted_at' => 'datetime',
            'revoked_at' => 'datetime',
            'evidence' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Parcel, $this> */
    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }
}
