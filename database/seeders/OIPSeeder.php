<?php

namespace Database\Seeders;

use App\Models\Career;
use App\Models\OIP;
use App\Services\CareerSeedData;
use Illuminate\Database\Seeder;

class OIPSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(CareerSeedData $seedData): void
    {
        foreach ($seedData->rows() as $profile) {
            $career = Career::withTrashed()->where('onet_soc_code', $profile['onet_soc_code'])->firstOrFail();
            if ($career->trashed()) {
                continue;
            }

            OIP::updateOrCreate(
                ['career_id' => $career->id],
                [
                    'realistic' => $profile['realistic'],
                    'investigative' => $profile['investigative'],
                    'artistic' => $profile['artistic'],
                    'social' => $profile['social'],
                    'enterprising' => $profile['enterprising'],
                    'conventional' => $profile['conventional'],
                    'source_reference' => $profile['source_reference'] ?? 'O*NET Interests dataset',
                    ...(isset($profile['onet_version']) ? ['onet_version' => $profile['onet_version']] : []),
                ],
            );
        }
    }
}
