<?php

namespace App\Models;

use App\Enums\AlertStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ComplianceAlert extends Model
{
    protected $fillable = [
        'public_id',
        'operator_id',
        'parcel_id',
        'type',
        'severity',
        'rule_code',
        'title',
        'explanation',
        'risk_assessment_id',
        'trace_id',
        'dedupe_key',
        'status',
        'first_detected_at',
        'last_detected_at',
        'detected_count',
        'acknowledged_by',
        'acknowledged_at',
        'escalated_at',
        'resolved_by',
        'resolved_at',
        'resolution_note',
        'overridden_by',
        'overridden_at',
        'override_reason',
    ];

    protected function casts(): array
    {
        return [
            'explanation' => 'array',
            'first_detected_at' => 'datetime',
            'last_detected_at' => 'datetime',
            'detected_count' => 'integer',
            'acknowledged_at' => 'datetime',
            'escalated_at' => 'datetime',
            'resolved_at' => 'datetime',
            'overridden_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Operator, $this> */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    /** @return BelongsTo<Parcel, $this> */
    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }

    /** @return BelongsTo<RiskAssessment, $this> */
    public function riskAssessment(): BelongsTo
    {
        return $this->belongsTo(RiskAssessment::class, 'risk_assessment_id');
    }

    /** @return BelongsTo<ParcelTrace, $this> */
    public function trace(): BelongsTo
    {
        return $this->belongsTo(ParcelTrace::class, 'trace_id');
    }

    /** @return HasMany<AlertAction, $this> */
    public function actions(): HasMany
    {
        return $this->hasMany(AlertAction::class, 'alert_id')->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /** @return BelongsTo<User, $this> */
    public function overrider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'overridden_by');
    }

    public function statusEnum(): AlertStatus
    {
        return AlertStatus::tryFrom($this->status) ?? AlertStatus::Open;
    }
}
