<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the app's day-one data. `php artisan migrate --seed` is the
     * bootstrap path in the PRD, so this just delegates to OwnPack's seed.
     */
    public function run(): void
    {
        $this->call(OwnPackSeeder::class);
    }
}
