<?php

namespace Database\Seeders;

use App\Models\Career;
use App\Models\Mapping;
use App\Services\CareerSeedData;
use Illuminate\Database\Seeder;

class MapSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(CareerSeedData $seedData): void
    {
        foreach ($seedData->rows() as $mapping) {
            $career = Career::where('onet_soc_code', $mapping['onet_soc_code'])->firstOrFail();

            Mapping::updateOrCreate(
                ['career_id' => $career->id],
                ['emasco_code' => $mapping['emasco_code'], 'emasco_title' => $mapping['emasco_title']],
            );
        }
    }
}
