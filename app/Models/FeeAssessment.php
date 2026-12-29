<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeAssessment extends Model
{
    protected $fillable = [
        'public_id',
        'operator_id',
        'period',
        'fee_basis',
        'rate_percent',
        'base_amount_mwk',
        'assessed_mwk',
        'paid_mwk',
        'outstanding_mwk',
        'due_date',
        'payment_status',
        'payment_reference',
        'source',
        'synced_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'rate_percent' => 'decimal:2',
            'base_amount_mwk' => 'decimal:2',
            'assessed_mwk' => 'decimal:2',
            'paid_mwk' => 'decimal:2',
            'outstanding_mwk' => 'decimal:2',
            'due_date' => 'date',
            'synced_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Operator, $this> */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    /** @return HasMany<FeeAssessmentEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(FeeAssessmentEvent::class);
    }

    public function isOverdue(): bool
    {
        return (float) $this->outstanding_mwk > 0 && $this->due_date !== null && $this->due_date->isPast();
    }

    public function statusLabel(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Paid',
            'partial' => 'Part paid',
            'waived' => 'Waived',
            default => 'Unpaid',
        };
    }

    public function statusBadgeClasses(): string
    {
        return match ($this->payment_status) {
            'paid' => 'bg-emerald-100 text-emerald-800',
            'partial' => 'bg-amber-100 text-amber-800',
            'waived' => 'bg-slate-100 text-slate-700',
            default => 'bg-rose-100 text-rose-800',
        };
    }
}
