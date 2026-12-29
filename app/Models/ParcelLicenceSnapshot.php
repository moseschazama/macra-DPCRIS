<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParcelLicenceSnapshot extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'parcel_id',
        'operator_id',
        'operator_licence_id',
        'licence_no',
        'category',
        'status',
        'issued_at',
        'expires_at',
        'source',
        'raw_payload_hash',
        'captured_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'expires_at' => 'date',
            'captured_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Parcel, $this> */
    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }
}
