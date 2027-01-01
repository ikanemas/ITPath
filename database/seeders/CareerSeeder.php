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
            $record = Career::withTrashed()->firstOrNew(['onet_soc_code' => $career['onet_soc_code']]);
            if ($record->trashed()) {
                continue;
            }

            $attributes = ['name' => $career['name'], 'is_active' => $record->exists ? $record->is_active : true];

            if (array_key_exists('description', $career)) {
                $attributes['description'] = $career['description'];
            }

            foreach (['catalogue_group', 'selection_basis'] as $field) {
                if (array_key_exists($field, $career)) {
                    $attributes[$field] = $career[$field];
                }
            }

            $record->fill($attributes)->save();
        }
    }
}
