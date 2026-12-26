<?php

namespace Database\Seeders;

use App\Models\Career;
use App\Services\CareerSeedData;
use Illuminate\Database\Seeder;

class CareerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(CareerSeedData $seedData): void
    {
        foreach ($seedData->rows() as $career) {
            $attributes = ['name' => $career['name'], 'is_active' => true];

            if (array_key_exists('description', $career)) {
                $attributes['description'] = $career['description'];
            }

            Career::updateOrCreate(
                ['onet_soc_code' => $career['onet_soc_code']],
                $attributes,
            );
        }
    }
}
