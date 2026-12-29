<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\District;
use App\Models\Operator;
use App\Models\Route;
use App\Models\WeightBand;
use App\Services\LicensingService;
use Illuminate\Database\Seeder;

class OperatorSeeder extends Seeder
{
    public function run(LicensingService $licensing): void
    {
        $operators = [
            ['name' => 'MKC National Couriers (MOCK)', 'short_code' => 'MKC', 'operator_type' => 'courier', 'contact_email' => 'ops@mkc.mock', 'contact_phone' => '+265991000001'],
            ['name' => 'MLK Last-Mile Logistics (MOCK)', 'short_code' => 'MLK', 'operator_type' => 'courier', 'contact_email' => 'ops@mlk.mock', 'contact_phone' => '+265991000002'],
            ['name' => 'MFL FastLine Express (MOCK)', 'short_code' => 'MFL', 'operator_type' => 'express', 'contact_email' => 'ops@mfl.mock', 'contact_phone' => '+265992000003'],
            ['name' => 'MCD Cross-Border Movers (MOCK)', 'short_code' => 'MCD', 'operator_type' => 'courier', 'contact_email' => 'ops@mcd.mock', 'contact_phone' => '+265993000004'],
        ];

        $byCode = [];
        foreach ($operators as $attributes) {
            $byCode[$attributes['short_code']] = Operator::query()->updateOrCreate(
                ['short_code' => $attributes['short_code']],
                array_merge(['status' => 'active'], $attributes),
            );
        }

        $licensing->syncAll();

        $branches = [
            'MKC' => [
                ['district' => 'Lilongwe', 'code' => 'MKC-LLW', 'name' => 'Lilongwe head office', 'address' => 'Area 3, Lilongwe'],
                ['district' => 'Blantyre', 'code' => 'MKC-BT', 'name' => 'Blantyre branch', 'address' => 'Victoria Avenue, Blantyre'],
                ['district' => 'Mzimba', 'code' => 'MKC-MZU', 'name' => 'Mzuzu branch', 'address' => 'Mzimba Road, Mzuzu'],
            ],
            'MLK' => [
                ['district' => 'Lilongwe', 'code' => 'MLK-LLW', 'name' => 'Lilongwe depot', 'address' => 'Kanengo, Lilongwe'],
                ['district' => 'Zomba', 'code' => 'MLK-ZOM', 'name' => 'Zomba branch', 'address' => 'M1 Road, Zomba'],
            ],
            'MFL' => [
                ['district' => 'Blantyre', 'code' => 'MFL-BT', 'name' => 'Blantyre hub', 'address' => 'Makata, Blantyre'],
                ['district' => 'Mzimba', 'code' => 'MFL-MZU', 'name' => 'Mzuzu branch', 'address' => 'Chikwina Road, Mzuzu'],
            ],
            'MCD' => [
                ['district' => 'Mwanza', 'code' => 'MCD-MWA', 'name' => 'Mwanza border office', 'address' => 'Mwanza border post'],
                ['district' => 'Blantyre', 'code' => 'MCD-BT', 'name' => 'Blantyre office', 'address' => 'Haile Selassie Road, Blantyre'],
            ],
        ];

        foreach ($branches as $code => $rows) {
            foreach ($rows as $row) {
                Branch::query()->updateOrCreate(
                    ['operator_id' => $byCode[$code]->id, 'code' => $row['code']],
                    [
                        'district_id' => $this->districtId($row['district']),
                        'name' => $row['name'],
                        'address' => $row['address'],
                    ],
                );
            }
        }

        $bands = [
            ['label' => '0 – 0.5 kg', 'min_kg' => 0, 'max_kg' => 0.5, 'sort' => 1],
            ['label' => '0.5 – 1 kg', 'min_kg' => 0.5, 'max_kg' => 1, 'sort' => 2],
            ['label' => '1 – 2 kg', 'min_kg' => 1, 'max_kg' => 2, 'sort' => 3],
            ['label' => '2 – 5 kg', 'min_kg' => 2, 'max_kg' => 5, 'sort' => 4],
            ['label' => '5 – 10 kg', 'min_kg' => 5, 'max_kg' => 10, 'sort' => 5],
            ['label' => '10 – 20 kg', 'min_kg' => 10, 'max_kg' => 20, 'sort' => 6],
            ['label' => '20 – 50 kg', 'min_kg' => 20, 'max_kg' => 50, 'sort' => 7],
        ];

        foreach ($bands as $band) {
            WeightBand::query()->updateOrCreate(
                ['operator_id' => null, 'label' => $band['label']],
                ['min_kg' => $band['min_kg'], 'max_kg' => $band['max_kg'], 'sort' => $band['sort']],
            );
        }

        $routes = [
            'MKC' => [
                ['name' => 'Lilongwe – Blantyre', 'origin' => 'Lilongwe', 'destination' => 'Blantyre', 'service_type' => 'standard'],
                ['name' => 'Lilongwe – Mzuzu', 'origin' => 'Lilongwe', 'destination' => 'Mzimba', 'service_type' => 'standard'],
                ['name' => 'Blantyre – Lilongwe', 'origin' => 'Blantyre', 'destination' => 'Lilongwe', 'service_type' => 'standard'],
                ['name' => 'Lilongwe – Zomba (express)', 'origin' => 'Lilongwe', 'destination' => 'Zomba', 'service_type' => 'express'],
            ],
            'MLK' => [
                ['name' => 'Lilongwe – Blantyre', 'origin' => 'Lilongwe', 'destination' => 'Blantyre', 'service_type' => 'standard'],
                ['name' => 'Lilongwe – Zomba', 'origin' => 'Lilongwe', 'destination' => 'Zomba', 'service_type' => 'standard'],
            ],
            'MFL' => [
                ['name' => 'Blantyre – Lilongwe', 'origin' => 'Blantyre', 'destination' => 'Lilongwe', 'service_type' => 'standard'],
                ['name' => 'Blantyre – Zomba', 'origin' => 'Blantyre', 'destination' => 'Zomba', 'service_type' => 'standard'],
            ],
            'MCD' => [
                ['name' => 'Blantyre – Mwanza border', 'origin' => 'Blantyre', 'destination' => 'Mwanza', 'service_type' => 'cross_border'],
                ['name' => 'Lilongwe – Mwanza border', 'origin' => 'Lilongwe', 'destination' => 'Mwanza', 'service_type' => 'cross_border'],
            ],
        ];

        foreach ($routes as $code => $rows) {
            foreach ($rows as $row) {
                Route::query()->updateOrCreate(
                    [
                        'operator_id' => $byCode[$code]->id,
                        'origin_district_id' => $this->districtId($row['origin']),
                        'destination_district_id' => $this->districtId($row['destination']),
                        'service_type' => $row['service_type'],
                    ],
                    ['name' => $row['name'], 'active' => true],
                );
            }
        }
    }

    private function districtId(string $name): int
    {
        return (int) District::query()->where('name', $name)->value('id');
    }
}
