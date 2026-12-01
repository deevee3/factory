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
     * The paid "Finish-a-book pack": seven day-by-day templates stored as
     * rows, so "Start this template" can create a session with a preset
     * duration. Seeded from the PRD's day-one seed data.
     */
    public function up(): void
    {
        Schema::create('attention_repair_pack_items', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('type');
            $table->integer('day');
            $table->integer('duration_minutes');
            $table->string('action');
            $table->string('instructions')->nullable();
            $table->timestamps();
        });

        DB::table('attention_repair_pack_items')->insert([
            ['title' => 'Chapter 1', 'type' => 'Book chapter', 'day' => 1, 'duration_minutes' => 25, 'action' => 'Start a 25-minute session and log every distraction', 'instructions' => 'Notice, log, continue. Do not judge the count — just count it.', 'created_at' => now()],
            ['title' => 'Chapter 2', 'type' => 'Book chapter', 'day' => 2, 'duration_minutes' => 25, 'action' => 'Reuse the same session target; compare distraction count', 'instructions' => 'Same target, same length. Compare the distraction count with day 1.', 'created_at' => now()],
            ['title' => 'Article', 'type' => 'Article', 'day' => 3, 'duration_minutes' => 15, 'action' => 'Finish one article without switching tabs', 'instructions' => 'One tab, one article. Log every time you leave it.', 'created_at' => now()],
            ['title' => 'Podcast', 'type' => 'Podcast', 'day' => 4, 'duration_minutes' => 45, 'action' => 'Run one longer session with a 25-minute checkpoint', 'instructions' => 'Run the full 45 minutes in one go; log every distraction along the way.', 'created_at' => now()],
            ['title' => 'Chapter 3', 'type' => 'Book chapter', 'day' => 5, 'duration_minutes' => 25, 'action' => 'Apply the 25-minute template and save the reflection', 'instructions' => 'End the session and read the saved reflection before starting the next one.', 'created_at' => now()],
            ['title' => 'Review', 'type' => 'Review', 'day' => 6, 'duration_minutes' => 10, 'action' => "Review the week's sessions and choose the next target", 'instructions' => 'Open Session history and look at distraction counts, not just duration.', 'created_at' => now()],
            ['title' => 'Finish', 'type' => 'Book chapter', 'day' => 7, 'duration_minutes' => 30, 'action' => 'Complete one final session and export the history', 'instructions' => 'Export the CSV from Session history and keep it.', 'created_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attention_repair_pack_items');
    }
};
