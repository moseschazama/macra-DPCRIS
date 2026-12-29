<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReconciliationException extends Model
{
    public const OPEN_STATUSES = ['open', 'under_review'];

    protected $fillable = [
        'public_id',
        'reference',
        'operator_id',
        'period',
        'type',
        'severity',
        'parcel_id',
        'expected_mwk',
        'actual_mwk',
        'variance_mwk',
        'variance_parcels',
        'description',
        'status',
        'reviewer_user_id',
        'review_note',
        'detected_at',
        'resolved_at',
        'fingerprint',
    ];

    protected function casts(): array
    {
        return [
            'expected_mwk' => 'decimal:2',
            'actual_mwk' => 'decimal:2',
            'variance_mwk' => 'decimal:2',
            'variance_parcels' => 'integer',
            'detected_at' => 'datetime',
            'resolved_at' => 'datetime',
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

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_user_id');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'revenue_variance' => 'Declared revenue differs from recorded charges',
            'volume_variance' => 'Declared volume differs from recorded parcels',
            'omitted_transaction' => 'Recorded parcel has no revenue record',
            'duplicate_transaction' => 'Possible duplicate transaction',
            'tariff_exception' => 'Charged amount differs from the tariff',
            'unpaid_fee' => 'Regulatory fee outstanding past due date',
            'missing_declaration' => 'No revenue declaration for the period',
            default => ucfirst(str_replace('_', ' ', $type)),
        };
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'under_review' => 'Under review',
            'resolved' => 'Resolved',
            'accepted' => 'Accepted as explained',
            default => 'Open',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this->status) {
            'resolved' => 'bg-emerald-100 text-emerald-800',
            'accepted' => 'bg-slate-100 text-slate-700',
            'under_review' => 'bg-sky-100 text-sky-800',
            default => 'bg-rose-100 text-rose-800',
        };
    }

    public function severityBadgeClasses(): string
    {
        return match ($this->severity) {
            'critical' => 'bg-rose-100 text-rose-800',
            'high' => 'bg-orange-100 text-orange-800',
            'low' => 'bg-slate-100 text-slate-700',
            default => 'bg-amber-100 text-amber-800',
        };
    }
}
