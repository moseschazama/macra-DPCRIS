<?php

namespace App\Models;

use App\Enums\ComplaintStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    protected $fillable = [
        'reference',
        'parcel_id',
        'operator_id',
        'complainant_customer_id',
        'complainant_name',
        'complainant_phone_enc',
        'complainant_phone_hash',
        'complainant_email_enc',
        'category',
        'description',
        'priority',
        'status',
        'assigned_to_user_id',
        'resolution_summary',
        'resolved_at',
        'satisfaction_rating',
        'satisfaction_comment',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
            'satisfaction_rating' => 'integer',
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

    /** @return BelongsTo<Customer, $this> */
    public function complainantCustomer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'complainant_customer_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    /** @return HasMany<ComplaintEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(ComplaintEvent::class)->orderBy('id');
    }

    /** @return HasMany<EvidenceFile, $this> */
    public function evidenceFiles(): HasMany
    {
        return $this->hasMany(EvidenceFile::class)->orderBy('id');
    }

    public function statusEnum(): ComplaintStatus
    {
        return ComplaintStatus::tryFrom($this->status) ?? ComplaintStatus::Submitted;
    }

    /** @return Attribute<string|null, never> */
    protected function complainantPhone(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->complainant_phone_enc ? decryptString($this->complainant_phone_enc) : null);
    }

    /** @return Attribute<string|null, never> */
    protected function complainantEmail(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->complainant_email_enc ? decryptString($this->complainant_email_enc) : null);
    }
}
