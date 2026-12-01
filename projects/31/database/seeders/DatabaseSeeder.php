<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the app's starting data: 5 competitor winners, 5 variation rules,
     * the keyword/body/CTA maps, plan limits, the default Reynard's product,
     * and the render-path labels (PRD: "Seed data ships on day one").
     */
    public function run(): void
    {
        $this->call(AdLoopSeeder::class);
    }
}
