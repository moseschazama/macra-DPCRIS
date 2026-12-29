<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class ReferenceSeeder extends Seeder
{
    /**
     * Seed the 28 Malawi districts plus roles and permissions from config/dpcris.php.
     */
    public function run(): void
    {
        $districts = [
            // Northern Region
            ['name' => 'Chitipa', 'region' => 'Northern'],
            ['name' => 'Karonga', 'region' => 'Northern'],
            ['name' => 'Likoma', 'region' => 'Northern'],
            ['name' => 'Mzimba', 'region' => 'Northern'],
            ['name' => 'Nkhata Bay', 'region' => 'Northern'],
            ['name' => 'Rumphi', 'region' => 'Northern'],
            // Central Region
            ['name' => 'Dedza', 'region' => 'Central'],
            ['name' => 'Dowa', 'region' => 'Central'],
            ['name' => 'Kasungu', 'region' => 'Central'],
            ['name' => 'Lilongwe', 'region' => 'Central'],
            ['name' => 'Mchinji', 'region' => 'Central'],
            ['name' => 'Nkhotakota', 'region' => 'Central'],
            ['name' => 'Ntcheu', 'region' => 'Central'],
            ['name' => 'Ntchisi', 'region' => 'Central'],
            ['name' => 'Salima', 'region' => 'Central'],
            // Southern Region
            ['name' => 'Balaka', 'region' => 'Southern'],
            ['name' => 'Blantyre', 'region' => 'Southern'],
            ['name' => 'Chikwawa', 'region' => 'Southern'],
            ['name' => 'Chiradzulu', 'region' => 'Southern'],
            ['name' => 'Machinga', 'region' => 'Southern'],
            ['name' => 'Mangochi', 'region' => 'Southern'],
            ['name' => 'Mulanje', 'region' => 'Southern'],
            ['name' => 'Mwanza', 'region' => 'Southern'],
            ['name' => 'Neno', 'region' => 'Southern'],
            ['name' => 'Nsanje', 'region' => 'Southern'],
            ['name' => 'Phalombe', 'region' => 'Southern'],
            ['name' => 'Thyolo', 'region' => 'Southern'],
            ['name' => 'Zomba', 'region' => 'Southern'],
        ];

        foreach ($districts as $district) {
            District::query()->updateOrCreate(['name' => $district['name']], ['region' => $district['region']]);
        }

        $permissionIds = [];
        foreach ((array) config('dpcris.permissions', []) as $name) {
            $permission = Permission::query()->firstOrCreate(['name' => $name]);
            $permissionIds[$name] = $permission->id;
        }

        foreach ((array) config('dpcris.roles', []) as $name => $definition) {
            $role = Role::query()->updateOrCreate(
                ['name' => $name],
                ['label' => $definition['label'] ?? ucfirst($name), 'scope' => $definition['scope'] ?? 'staff'],
            );

            $declared = $definition['permissions'] ?? [];
            $ids = in_array('*', $declared, true)
                ? array_values($permissionIds)
                : array_values(array_intersect_key($permissionIds, array_flip($declared)));

            $role->permissions()->sync($ids);
        }
    }
}
