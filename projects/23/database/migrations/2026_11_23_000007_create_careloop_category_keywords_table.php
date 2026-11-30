<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * careloop_category_keywords: the keyword map used to classify a task
     * from its title (PRD "Rules and seed data").
     */
    public function up(): void
    {
        Schema::create('careloop_category_keywords', function (Blueprint $table) {
            $table->id();
            $table->string('category');
            $table->string('keyword');
            $table->timestamps();

            $table->index('category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('careloop_category_keywords');
    }
};
