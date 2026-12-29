<?php

namespace App\Models;

use App\Enums\ParcelStatus;
use App\Enums\ServiceState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Parcel extends Model
{
    protected $fillable = [
        'public_id',
        'tracking_no',
        'client_parcel_uuid',
        'operator_id',
        'branch_id',
        'registered_by_agent_id',
        'created_by_user_id',
        'sender_name',
        'sender_phone_enc',
        'sender_phone_hash',
        'sender_email_enc',
        'sender_email_hash',
        'receiver_name',
        'receiver_phone_enc',
        'receiver_phone_hash',
        'receiver_email_enc',
        'receiver_email_hash',
        'origin_district_id',
        'destination_district_id',
        'route_id',
        'service_type',
        'weight_kg',
        'weight_band_id',
        'declared_value_mwk',
        'applied_tariff_mwk',
        'expected_tariff_mwk',
        'tariff_id',
        'tariff_mismatch',
        'licence_snapshot_id',
        'service_standard_id',
        'commitment_basis_at',
        'commitment_due_at',
        'status',
        'status_updated_at',
        'delivered_at',
        'last_event_id',
        'service_state',
        'risk_score',
        'risk_band',
        'source',
        'registered_at',
    ];

    protected function casts(): array
    {
        return [
            'weight_kg' => 'decimal:3',
            'declared_value_mwk' => 'decimal:2',
            'applied_tariff_mwk' => 'decimal:2',
            'expected_tariff_mwk' => 'decimal:2',
            'tariff_mismatch' => 'boolean',
            'commitment_basis_at' => 'datetime',
            'commitment_due_at' => 'datetime',
            'status_updated_at' => 'datetime',
            'delivered_at' => 'datetime',
            'registered_at' => 'datetime',
            'risk_score' => 'integer',
        ];
    }

    /** @return BelongsTo<Operator, $this> */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<Agent, $this> */
    public function registeredByAgent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'registered_by_agent_id');
    }

    /** @return BelongsTo<User, $this> */
    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** @return BelongsTo<District, $this> */
    public function originDistrict(): BelongsTo
    {
        return $this->belongsTo(District::class, 'origin_district_id');
    }

    /** @return BelongsTo<District, $this> */
    public function destinationDistrict(): BelongsTo
    {
        return $this->belongsTo(District::class, 'destination_district_id');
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

    /** @return BelongsTo<Tariff, $this> */
    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }

    /** @return BelongsTo<ServiceStandard, $this> */
    public function serviceStandard(): BelongsTo
    {
        return $this->belongsTo(ServiceStandard::class);
    }

    /** @return HasMany<ParcelEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(ParcelEvent::class)->orderBy('sequence');
    }

    /** @return BelongsTo<ParcelEvent, $this> */
    public function lastEvent(): BelongsTo
    {
        return $this->belongsTo(ParcelEvent::class, 'last_event_id');
    }

    /** @return HasOne<ParcelLicenceSnapshot, $this> */
    public function licenceSnapshot(): HasOne
    {
        return $this->hasOne(ParcelLicenceSnapshot::class);
    }

    /** @return HasOne<RevenueRecord, $this> */
    public function revenueRecord(): HasOne
    {
        return $this->hasOne(RevenueRecord::class);
    }

    /** @return HasMany<ServiceStandardEvaluation, $this> */
    public function evaluations(): HasMany
    {
        return $this->hasMany(ServiceStandardEvaluation::class);
    }

    /** @return HasMany<RiskAssessment, $this> */
    public function assessments(): HasMany
    {
        return $this->hasMany(RiskAssessment::class);
    }

    /** @return HasMany<ComplianceAlert, $this> */
    public function alerts(): HasMany
    {
        return $this->hasMany(ComplianceAlert::class);
    }

    /** @return HasMany<ParcelTrace, $this> */
    public function traces(): HasMany
    {
        return $this->hasMany(ParcelTrace::class);
    }

    /** @return HasMany<Consent, $this> */
    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    /** @return HasMany<Notification, $this> */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /** @return HasMany<Complaint, $this> */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    /** @param Builder<Parcel> $query */
    public function scopeForOperator(Builder $query, int $operatorId): void
    {
        $query->where('operator_id', $operatorId);
    }

    /** @param Builder<Parcel> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereNotIn('status', ['collected', 'cancelled', 'returned']);
    }

    public function statusEnum(): ParcelStatus
    {
        return ParcelStatus::tryFrom($this->status) ?? ParcelStatus::Registered;
    }

    public function serviceStateEnum(): ServiceState
    {
        return ServiceState::tryFrom((string) $this->service_state) ?? ServiceState::Unassessed;
    }

    public function isTerminal(): bool
    {
        return $this->statusEnum()->isTerminal();
    }

    /** @return Attribute<string|null, never> */
    protected function senderPhone(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->sender_phone_enc ? decryptString($this->sender_phone_enc) : null);
    }

    /** @return Attribute<string|null, never> */
    protected function receiverPhone(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->receiver_phone_enc ? decryptString($this->receiver_phone_enc) : null);
    }

    /** @return Attribute<string|null, never> */
    protected function senderEmail(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->sender_email_enc ? decryptString($this->sender_email_enc) : null);
    }

    /** @return Attribute<string|null, never> */
    protected function receiverEmail(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->receiver_email_enc ? decryptString($this->receiver_email_enc) : null);
    }
}
