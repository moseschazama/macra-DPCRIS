<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends Model
{
    protected $fillable = ['name', 'region'];

    /** @return HasMany<Branch, $this> */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /** @return HasMany<Parcel, $this> */
    public function outgoingParcels(): HasMany
    {
        return $this->hasMany(Parcel::class, 'origin_district_id');
    }

    /** @return HasMany<Parcel, $this> */
    public function incomingParcels(): HasMany
    {
        return $this->hasMany(Parcel::class, 'destination_district_id');
    }
}
