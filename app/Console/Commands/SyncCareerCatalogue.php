<?php

namespace App\Console\Commands;

use App\Services\CareerSeedData;
use App\Services\CareerSkillData;
use Database\Seeders\CareerSeeder;
use Database\Seeders\CareerSkillSeeder;
use Database\Seeders\MapSeeder;
use Database\Seeders\OIPSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncCareerCatalogue extends Command
{
    protected $signature = 'careers:sync-catalogue {--dry-run : Validate and report without writing} {--force : Allow the import in production}';

    protected $description = 'Import the versioned career, RIASEC and skills catalogue without resetting student records';

    public function handle(CareerSeedData $careers, CareerSkillData $skills): int
    {
        $rows = $careers->rows();
        $data = $skills->read();
        $codes = array_column($rows, 'onet_soc_code');

        if (array_diff($codes, array_keys($data['careers'])) !== [] || array_diff(array_keys($data['careers']), $codes) !== []) {
            $this->error('Career and skill seed files contain different occupation codes.');

            return self::FAILURE;
        }

        $this->info(count($rows).' careers; '.array_sum(array_map('count', $data['careers'])).' skill links; O*NET '.$data['version'].'.');

        if ($this->option('dry-run')) {
            $this->info('Validation passed. No records were changed.');

            return self::SUCCESS;
        }

        if (app()->isProduction() && ! $this->option('force')) {
            $this->error('Use --force for an intentional production catalogue import.');

            return self::FAILURE;
        }

        DB::transaction(function (): void {
            foreach ([CareerSeeder::class, OIPSeeder::class, MapSeeder::class, CareerSkillSeeder::class] as $seeder) {
                app()->call([app($seeder), 'run']);
            }
        });

        $this->info('Catalogue imported. Existing career IDs and student records were preserved.');

        return self::SUCCESS;
    }
}
