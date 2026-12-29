<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeAssessmentEvent extends Model
{
    protected $fillable = [
        'fee_assessment_id',
        'type',
        'event_key',
        'occurred_at',
        'amount_mwk',
        'reference',
        'actor_label',
        'body',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'amount_mwk' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<FeeAssessment, $this> */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(FeeAssessment::class, 'fee_assessment_id');
    }
}
