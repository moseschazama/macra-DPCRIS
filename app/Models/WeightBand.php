<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeightBand extends Model
{
    protected $fillable = ['operator_id', 'label', 'min_kg', 'max_kg', 'sort'];

    protected function casts(): array
    {
        return [
            'min_kg' => 'decimal:3',
            'max_kg' => 'decimal:3',
        ];
    }

    /** @return HasMany<Tariff, $this> */
    public function tariffs(): HasMany
    {
        return $this->hasMany(Tariff::class);
    }

    public function contains(float $weightKg): bool
    {
        if ($weightKg < (float) $this->min_kg) {
            return false;
        }

        return $this->max_kg === null || $weightKg <= (float) $this->max_kg;
    }
}
