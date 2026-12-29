<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskAssessment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'parcel_id',
        'operator_id',
        'score',
        'band',
        'rule_version',
        'inputs_hash',
        'reasons',
        'evaluated_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'reasons' => 'array',
            'evaluated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Parcel, $this> */
    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }
}
