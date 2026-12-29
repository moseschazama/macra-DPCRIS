<?php

namespace App\Services;

use App\Models\Route;
use App\Models\Tariff;
use App\Models\WeightBand;
use Illuminate\Support\Carbon;

class TariffResolver
{
    public function resolve(
        int $operatorId,
        int $originDistrictId,
        int $destinationDistrictId,
        string $serviceType,
        float $weightKg,
        mixed $at = null,
    ): ?Tariff {
        $date = $at ? Carbon::parse($at) : now();

        $band = $this->bandFor($operatorId, $weightKg);
        if ($band === null) {
            return null;
        }

        $route = $this->routeFor($operatorId, $originDistrictId, $destinationDistrictId, $serviceType);

        $query = Tariff::query()
            ->where('operator_id', $operatorId)
            ->where('service_type', $serviceType)
            ->where('weight_band_id', $band->id)
            ->where('status', 'active')
            ->whereDate('effective_from', '<=', $date->toDateString())
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date->toDateString());
            })
            ->where(function ($q) use ($route) {
                $q->whereNull('route_id');
                if ($route !== null) {
                    $q->orWhere('route_id', $route->id);
                }
            })
            ->orderByRaw('CASE WHEN route_id IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('effective_from')
            ->orderByDesc('id');

        return $query->first();
    }

    public function bandFor(int $operatorId, float $weightKg): ?WeightBand
    {
        $bands = WeightBand::query()
            ->where(function ($q) use ($operatorId) {
                $q->where('operator_id', $operatorId)->orWhereNull('operator_id');
            })
            ->orderByRaw('CASE WHEN operator_id IS NULL THEN 1 ELSE 0 END')
            ->orderBy('sort')
            ->orderBy('min_kg')
            ->get();

        foreach ($bands as $band) {
            if ($band->contains($weightKg)) {
                return $band;
            }
        }

        return null;
    }

    public function routeFor(int $operatorId, int $originDistrictId, int $destinationDistrictId, string $serviceType): ?Route
    {
        return Route::query()
            ->where('operator_id', $operatorId)
            ->where('origin_district_id', $originDistrictId)
            ->where('destination_district_id', $destinationDistrictId)
            ->where('service_type', $serviceType)
            ->where('active', true)
            ->first();
    }
}
