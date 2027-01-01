<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([CareerSeeder::class]);
        $this->call([OIPSeeder::class]);
        $this->call([SFIP60Seeder::class]);
        $this->call([MapSeeder::class]);
        $this->call([CareerSkillSeeder::class]);
        $this->call([InformationSeeder::class]);

    }
}
