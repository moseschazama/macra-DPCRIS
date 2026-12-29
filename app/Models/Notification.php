<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $fillable = [
        'public_id',
        'operator_id',
        'parcel_id',
        'customer_id',
        'complaint_id',
        'channel',
        'recipient_enc',
        'recipient_hash',
        'template',
        'subject',
        'body',
        'payload',
        'consent_id',
        'status',
        'provider',
        'provider_message_id',
        'attempts',
        'last_error',
        'queued_at',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'attempts' => 'integer',
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Parcel, $this> */
    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }

    /** @return Attribute<string|null, never> */
    protected function recipient(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->recipient_enc ? decryptString($this->recipient_enc) : null);
    }
}
