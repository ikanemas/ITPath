<?php

namespace Database\Seeders;

use App\Models\Career;
use App\Models\CareerSkill;
use App\Services\CareerSkillData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CareerSkillSeeder extends Seeder
{
    public function run(CareerSkillData $source): void
    {
        $data = $source->read();
        $careers = Career::withTrashed()->whereIn('onet_soc_code', array_keys($data['careers']))->get()->keyBy('onet_soc_code');

        if ($careers->count() !== count($data['careers'])) {
            throw new RuntimeException('Seed the career catalogue before importing its skills.');
        }

        DB::transaction(function () use ($data, $careers): void {
            foreach ($data['careers'] as $code => $skills) {
                if ($careers[$code]->trashed()) {
                    continue;
                }

                $rows = array_map(static fn (array $skill): array => [
                    ...$skill, 'career_id' => $careers[$code]->id, 'source_version' => $data['version'],
                    'created_at' => now(), 'updated_at' => now(),
                ], $skills);

                foreach (array_chunk($rows, 200) as $chunk) {
                    CareerSkill::upsert($chunk, ['career_id', 'source_key'], array_diff(array_keys($chunk[0]), ['career_id', 'source_key', 'created_at']));
                }

                CareerSkill::query()->where('career_id', $careers[$code]->id)
                    ->whereNotIn('source_key', array_column($skills, 'source_key'))->delete();
            }
        });
    }
}
