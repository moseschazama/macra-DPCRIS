<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Operator extends Model
{
    protected $fillable = [
        'name',
        'short_code',
        'operator_type',
        'status',
        'contact_email',
        'contact_phone',
    ];

    /** @return HasMany<OperatorLicence, $this> */
    public function licences(): HasMany
    {
        return $this->hasMany(OperatorLicence::class);
    }

    /** @return HasMany<Branch, $this> */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Agent, $this> */
    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class);
    }

    /** @return HasMany<Route, $this> */
    public function routes(): HasMany
    {
        return $this->hasMany(Route::class);
    }

    /** @return HasMany<Tariff, $this> */
    public function tariffs(): HasMany
    {
        return $this->hasMany(Tariff::class);
    }

    /** @return HasMany<ServiceStandard, $this> */
    public function serviceStandards(): HasMany
    {
        return $this->hasMany(ServiceStandard::class);
    }

    /** @return HasMany<Parcel, $this> */
    public function parcels(): HasMany
    {
        return $this->hasMany(Parcel::class);
    }

    /** @return HasMany<ComplianceAlert, $this> */
    public function alerts(): HasMany
    {
        return $this->hasMany(ComplianceAlert::class);
    }

    /** @return HasMany<Complaint, $this> */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    /** @return HasMany<ApiClient, $this> */
    public function apiClients(): HasMany
    {
        return $this->hasMany(ApiClient::class);
    }

    /** @return HasMany<FeeAssessment, $this> */
    public function feeAssessments(): HasMany
    {
        return $this->hasMany(FeeAssessment::class);
    }

    /** @return HasMany<RevenueDeclaration, $this> */
    public function revenueDeclarations(): HasMany
    {
        return $this->hasMany(RevenueDeclaration::class);
    }

    /** @return HasMany<ReconciliationException, $this> */
    public function reconciliationExceptions(): HasMany
    {
        return $this->hasMany(ReconciliationException::class);
    }

    /** @param Builder<Operator> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', 'active');
    }

    public function latestLicence(): ?OperatorLicence
    {
        return $this->licences()->orderByDesc('last_synced_at')->orderByDesc('id')->first();
    }
}
