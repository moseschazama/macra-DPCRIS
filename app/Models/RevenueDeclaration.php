<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevenueDeclaration extends Model
{
    protected $fillable = [
        'public_id',
        'operator_id',
        'period',
        'declared_parcels',
        'declared_revenue_mwk',
        'channel',
        'source_reference',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'declared_parcels' => 'integer',
            'declared_revenue_mwk' => 'decimal:2',
            'submitted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Operator, $this> */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }
}
