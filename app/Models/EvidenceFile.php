<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvidenceFile extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'public_id',
        'complaint_id',
        'complaint_event_id',
        'parcel_id',
        'parcel_event_id',
        'uploaded_by_type',
        'uploaded_by_id',
        'original_name',
        'disk',
        'path',
        'mime',
        'size_bytes',
        'sha256',
        'visibility',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Complaint, $this> */
    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    /** @return BelongsTo<ComplaintEvent, $this> */
    public function complaintEvent(): BelongsTo
    {
        return $this->belongsTo(ComplaintEvent::class);
    }

    /** @return BelongsTo<ParcelEvent, $this> */
    public function parcelEvent(): BelongsTo
    {
        return $this->belongsTo(ParcelEvent::class);
    }

    /** @return BelongsTo<Parcel, $this> */
    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }
}
