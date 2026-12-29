<?php

namespace Database\Seeders;

use App\Models\Operator;
use App\Models\Route;
use App\Models\ServiceStandard;
use App\Models\Tariff;
use App\Models\User;
use App\Models\WeightBand;
use Illuminate\Database\Seeder;

class TariffStandardSeeder extends Seeder
{
    /** @var array<int, int> base MWK amount per weight band, in sort order */
    private const BAND_BASE = [1 => 2500, 2 => 3500, 3 => 5500, 4 => 8500, 5 => 14000, 6 => 22000, 7 => 38000];

    /** @var array<string, float> */
    private const SERVICE_MULTIPLIER = [
        'standard' => 1.0,
        'express' => 1.5,
        'freight' => 2.0,
        'cross_border' => 2.5,
    ];

    public function run(): void
    {
        $createdBy = User::query()->where('email', 'macra.admin@dpcris.mw')->value('id');

        $bands = WeightBand::query()->whereNull('operator_id')->orderBy('sort')->get();

        foreach (Operator::query()->orderBy('id')->get() as $operator) {
            foreach (self::SERVICE_MULTIPLIER as $serviceType => $multiplier) {
                foreach ($bands as $band) {
                    $amount = round((self::BAND_BASE[$band->sort] ?? 5000) * $multiplier, 2);

                    Tariff::query()->updateOrCreate(
                        [
                            'operator_id' => $operator->id,
                            'route_id' => null,
                            'service_type' => $serviceType,
                            'weight_band_id' => $band->id,
                        ],
                        [
                            'amount_mwk' => $amount,
                            'currency' => 'MWK',
                            'effective_from' => '2026-01-01',
                            'effective_to' => null,
                            'approval_ref' => sprintf('MOCK-APR-2026-%s-%s-B%d', $operator->short_code, strtoupper($serviceType), $band->sort),
                            'approved_at' => now(),
                            'status' => 'active',
                            'created_by' => $createdBy,
                        ],
                    );
                }
            }
        }

        if (! ServiceStandard::query()->whereNull('operator_id')->whereNull('route_id')->whereNull('service_type')->exists()) {
            ServiceStandard::query()->create([
                'operator_id' => null,
                'route_id' => null,
                'service_type' => null,
                'commitment_hours' => 72,
                'basis' => 'registered_at',
                'at_risk_ratio' => 0.75,
                'stale_after_hours' => 48,
                'auto_trace_after_hours' => 48,
                'escalate_after_hours' => 24,
                'severe_ratio' => 1.5,
                'effective_from' => '2026-01-01',
                'effective_to' => null,
                'active' => true,
                'created_by' => $createdBy,
            ]);
        }

        $mkc = Operator::query()->where('short_code', 'MKC')->first();
        $expressRoute = $mkc !== null
            ? Route::query()->where('operator_id', $mkc->id)->where('service_type', 'express')->first()
            : null;

        if ($mkc !== null && $expressRoute !== null && ! ServiceStandard::query()->where('operator_id', $mkc->id)->where('route_id', $expressRoute->id)->exists()) {
            ServiceStandard::query()->create([
                'operator_id' => $mkc->id,
                'route_id' => $expressRoute->id,
                'service_type' => 'express',
                'commitment_hours' => 24,
                'basis' => 'first_scan',
                'at_risk_ratio' => 0.5,
                'stale_after_hours' => 12,
                'auto_trace_after_hours' => 8,
                'escalate_after_hours' => 12,
                'severe_ratio' => 1.5,
                'effective_from' => '2026-01-01',
                'effective_to' => null,
                'active' => true,
                'created_by' => $createdBy,
            ]);
        }
    }
}
