<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('learning_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artifact_id')->constrained('learning_artifacts')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('learning_users')->cascadeOnDelete();
            $table->text('feedback');
            $table->string('next_sprint_goal');
            $table->timestamps();

            $table->index('artifact_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_reviews');
    }
};
