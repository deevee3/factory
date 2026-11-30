<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Reflection text is saved in the shared database, never browser-only.
     */
    public function up(): void
    {
        Schema::create('learning_reflections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_sprint_id')->constrained('learning_user_sprints')->cascadeOnDelete();
            $table->text('reflection_text');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_reflections');
    }
};
