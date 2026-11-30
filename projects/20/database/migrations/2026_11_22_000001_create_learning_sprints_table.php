<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * learning_sprints holds the Sprint Generation Rule: one row per
     * (goal category, level, time) rule from the PRD, with the keyword map
     * stored on the row so the rule engine lives in the shared database.
     * `fallback` marks the row used when a goal matches no keywords.
     */
    public function up(): void
    {
        Schema::create('learning_sprints', function (Blueprint $table) {
            $table->id();
            $table->string('goal_category');
            $table->string('level');
            $table->integer('time_hours');
            $table->json('keywords_json');
            $table->json('tasks_json');
            $table->json('resources_json');
            $table->string('checkpoint');
            $table->boolean('fallback')->default(false);
            $table->timestamps();

            $table->index('goal_category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_sprints');
    }
};
