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
     * Content types the user can focus on (PRD data model), plus the
     * reflection rules that decide the end-screen message. Day-one seed
     * data from the PRD is inserted here so `php artisan migrate` alone
     * gives the app working content on first run.
     */
    public function up(): void
    {
        Schema::create('attention_repair_content_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('default_duration_minutes');
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
        });

        Schema::create('attention_repair_reflection_rules', function (Blueprint $table) {
            $table->id();
            $table->integer('min_distractions');
            $table->integer('max_distractions');
            $table->string('message');
            $table->timestamps();
        });

        DB::table('attention_repair_content_types')->insert([
            ['name' => 'Movie', 'default_duration_minutes' => 120, 'is_sample' => true, 'created_at' => now()],
            ['name' => 'Book chapter', 'default_duration_minutes' => 30, 'is_sample' => true, 'created_at' => now()],
            ['name' => 'Article', 'default_duration_minutes' => 15, 'is_sample' => true, 'created_at' => now()],
            ['name' => 'Podcast', 'default_duration_minutes' => 45, 'is_sample' => true, 'created_at' => now()],
        ]);

        DB::table('attention_repair_reflection_rules')->insert([
            ['min_distractions' => 0, 'max_distractions' => 0, 'message' => 'You stayed present.'],
            ['min_distractions' => 1, 'max_distractions' => 3, 'message' => 'You noticed drift and kept going.'],
            ['min_distractions' => 4, 'max_distractions' => 1000000, 'message' => 'You logged drift; next session: 25 min.'],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attention_repair_reflection_rules');
        Schema::dropIfExists('attention_repair_content_types');
    }
};
