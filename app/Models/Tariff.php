<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tariff extends Model
{
    protected $fillable = [
        'operator_id',
        'route_id',
        'service_type',
        'weight_band_id',
        'amount_mwk',
        'currency',
        'effective_from',
        'effective_to',
        'approval_ref',
        'approved_at',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_mwk' => 'decimal:2',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Operator, $this> */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    /** @return BelongsTo<Route, $this> */
    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    /** @return BelongsTo<WeightBand, $this> */
    public function weightBand(): BelongsTo
    {
        return $this->belongsTo(WeightBand::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
