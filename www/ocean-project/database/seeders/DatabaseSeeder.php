<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            OceanExpressSeeder::class,
            AdministradorSeeder::class,
            EconomiaSeeder::class,
            CostosNoviembreSeeder::class,
        ]);
    }
}