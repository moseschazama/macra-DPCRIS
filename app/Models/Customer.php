<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'phone_enc',
        'phone_hash',
        'email_enc',
        'email_hash',
        'phone_verified_at',
    ];

    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Consent, $this> */
    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    /** @return HasMany<Complaint, $this> */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'complainant_customer_id');
    }

    /** @return HasMany<CustomerAddress, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class)->orderByDesc('is_default')->orderBy('label');
    }

    /** @return Attribute<string|null, never> */
    protected function phone(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->phone_enc ? decryptString($this->phone_enc) : null);
    }

    /** @return Attribute<string|null, never> */
    protected function email(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->email_enc ? decryptString($this->email_enc) : null);
    }
}
