<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the app's starting data.
     */
    public function run(): void
    {
        $this->call(CareloopSeeder::class);
    }
}
