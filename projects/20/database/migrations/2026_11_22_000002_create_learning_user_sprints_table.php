<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Each learner's selected sprint, its progress, and the computed
     * next action.
     */
    public function up(): void
    {
        Schema::create('learning_user_sprints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('learning_users')->cascadeOnDelete();
            $table->foreignId('sprint_id')->constrained('learning_sprints')->cascadeOnDelete();
            $table->text('goal_text');
            $table->string('level');
            $table->integer('time_hours');
            $table->string('status')->default('active');
            $table->integer('progress_percent')->default(0);
            $table->text('next_action')->nullable();
            $table->boolean('checkpoint_completed')->default(false);
            $table->timestamps();
            $table->timestamp('completed_at')->nullable();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_user_sprints');
    }
};
