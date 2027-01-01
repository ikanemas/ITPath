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
            if ($mapping['emasco_code'] === '' && $mapping['emasco_title'] === '') {
                continue;
            }

            $career = Career::withTrashed()->where('onet_soc_code', $mapping['onet_soc_code'])->firstOrFail();
            if ($career->trashed()) {
                continue;
            }
            $attributes = ['emasco_code' => $mapping['emasco_code'], 'emasco_title' => $mapping['emasco_title']];

            if (array_key_exists('mapping_notes', $mapping)) {
                $attributes['mapping_notes'] = $mapping['mapping_notes'];
            }

            Mapping::updateOrCreate(
                ['career_id' => $career->id],
                $attributes,
            );
        }
    }
}
