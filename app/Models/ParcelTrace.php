<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParcelTrace extends Model
{
    protected $fillable = [
        'public_id',
        'reference',
        'parcel_id',
        'operator_id',
        'alert_id',
        'reason',
        'opened_by_type',
        'opened_by_user_id',
        'status',
        'opened_at',
        'due_at',
        'operator_response',
        'responded_at',
        'closed_at',
        'closed_by_user_id',
        'outcome',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'due_at' => 'datetime',
            'responded_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Parcel, $this> */
    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }

    /** @return BelongsTo<Operator, $this> */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    /** @return BelongsTo<ComplianceAlert, $this> */
    public function alert(): BelongsTo
    {
        return $this->belongsTo(ComplianceAlert::class, 'alert_id');
    }

    /** @return BelongsTo<User, $this> */
    public function openedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function closedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by_user_id');
    }

    public function isOpen(): bool
    {
        return ! in_array($this->status, ['closed', 'cancelled'], true);
    }
}
