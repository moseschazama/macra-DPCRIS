<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with reference data and clearly labelled MOCK demo data.
     */
    public function run(): void
    {
        $this->call([
            ReferenceSeeder::class,
            OperatorSeeder::class,
            UserSeeder::class,
            TariffStandardSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
