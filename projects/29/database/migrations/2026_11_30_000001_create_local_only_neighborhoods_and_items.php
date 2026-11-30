<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Neighborhoods and local-only items. Both are seeded in the shared
     * database on day one (PRD seed data), so `php artisan migrate` alone
     * gives the app a working directory — no separate seeder step.
     */
    public function up(): void
    {
        Schema::create('local_only_neighborhoods', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('local_only_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('neighborhood_id')->constrained('local_only_neighborhoods')->cascadeOnDelete();
            $table->string('name');
            $table->string('location');
            $table->text('why_only_works_here');
            $table->boolean('is_featured')->default(false);
            $table->text('featured_story')->nullable();
            $table->timestamp('featured_until')->nullable();
            $table->timestamps();

            $table->index('neighborhood_id');
            $table->index('is_featured');
        });

        DB::table('local_only_neighborhoods')->insert([
            ['name' => 'Over-the-Rhine', 'slug' => 'over-the-rhine', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Eden Park', 'slug' => 'eden-park', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Clifton', 'slug' => 'clifton', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Norwood', 'slug' => 'norwood', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Covington', 'slug' => 'covington', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Downtown', 'slug' => 'downtown', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $neighborhoods = DB::table('local_only_neighborhoods')
            ->pluck('id', 'slug');

        // The PRD's five day-one items. Every one is place-bound to a named
        // Cincinnati spot, which is what the local-only rule checks against.
        $items = [
            [
                'slug' => 'downtown',
                'name' => 'Cincinnati Reds game day at Great American Ball Park',
                'location' => '100 Broadway, Cincinnati, OH 45202',
                'why' => 'The game day ritual depends on the local team, stadium, neighborhood traffic, and Cincinnati fans’ shared routine.',
            ],
            [
                'slug' => 'over-the-rhine',
                'name' => 'Over-the-Rhine street art walk',
                'location' => 'Over-the-Rhine, Cincinnati, OH 45202',
                'why' => 'The murals, blocks, and neighborhood history are specific to Over-the-Rhine; copying the walk elsewhere removes the local context.',
            ],
            [
                'slug' => 'downtown',
                'name' => 'Cincinnati Reds pre-game tailgate at Great American Ball Park',
                'location' => 'Great American Ball Park parking area, Cincinnati, OH 45202',
                'why' => 'The tailgate culture is tied to the Reds, the stadium location, and local fans’ game-day habits.',
            ],
            [
                'slug' => 'eden-park',
                'name' => 'Eden Park neighborhood block party',
                'location' => 'Eden Park, Cincinnati, OH 45202',
                'why' => 'The party depends on the specific street grid, neighbors, and local civic identity of Eden Park.',
            ],
            [
                'slug' => 'downtown',
                'name' => 'Cincinnati chili tasting at a local Cincinnati chili spot',
                'location' => 'Cincinnati, OH 45202',
                'why' => 'Cincinnati chili is a local food style tied to Cincinnati’s regional palate and neighborhood habits; it loses meaning when treated as a generic national trend.',
            ],
        ];

        foreach ($items as $item) {
            DB::table('local_only_items')->insert([
                'neighborhood_id' => $neighborhoods[$item['slug']],
                'name' => $item['name'],
                'location' => $item['location'],
                'why_only_works_here' => $item['why'],
                'is_featured' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('local_only_items');
        Schema::dropIfExists('local_only_neighborhoods');
    }
};
