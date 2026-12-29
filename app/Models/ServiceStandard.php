<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceStandard extends Model
{
    protected $fillable = [
        'operator_id',
        'route_id',
        'service_type',
        'commitment_hours',
        'basis',
        'at_risk_ratio',
        'stale_after_hours',
        'auto_trace_after_hours',
        'escalate_after_hours',
        'severe_ratio',
        'effective_from',
        'effective_to',
        'active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'commitment_hours' => 'integer',
            'at_risk_ratio' => 'decimal:3',
            'stale_after_hours' => 'integer',
            'auto_trace_after_hours' => 'integer',
            'escalate_after_hours' => 'integer',
            'severe_ratio' => 'decimal:3',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'active' => 'boolean',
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

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function label(): string
    {
        $scope = $this->service_type ?? 'all services';
        $route = $this->route_id ? ' · '.($this->route?->name ?? 'route') : '';

        return sprintf('%d h commitment · %s%s', $this->commitment_hours, $scope, $route);
    }
}
