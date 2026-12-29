<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceStandardEvaluation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'parcel_id',
        'operator_id',
        'service_standard_id',
        'state',
        'due_at',
        'hours_elapsed',
        'inputs',
        'evaluated_at',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'hours_elapsed' => 'decimal:2',
            'inputs' => 'array',
            'evaluated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Parcel, $this> */
    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }
}
