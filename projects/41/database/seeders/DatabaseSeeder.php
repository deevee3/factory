<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed OwnPath's day-one data: the asset keyword map, the seed checklists,
     * and the sample expenses shown on the landing page.
     */
    public function run(): void
    {
        $this->call(OwnPathSeeder::class);
    }
}
