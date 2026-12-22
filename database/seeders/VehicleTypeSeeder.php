<?php

namespace Database\Seeders;

use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class VehicleTypeSeeder extends Seeder
{
    public function run(): void
    {
        VehicleType::query()->updateOrCreate(
            ['slug' => 'carro'],
            ['name' => 'Carro'],
        );

        VehicleType::query()->updateOrCreate(
            ['slug' => 'moto'],
            ['name' => 'Moto'],
        );
    }
}
