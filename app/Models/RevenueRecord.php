<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevenueRecord extends Model
{
    protected $fillable = [
        'parcel_id',
        'operator_id',
        'tariff_id',
        'expected_amount_mwk',
        'applied_amount_mwk',
        'collected_amount_mwk',
        'balance_mwk',
        'status',
        'currency',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'expected_amount_mwk' => 'decimal:2',
            'applied_amount_mwk' => 'decimal:2',
            'collected_amount_mwk' => 'decimal:2',
            'balance_mwk' => 'decimal:2',
            'recorded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Parcel, $this> */
    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }
}
