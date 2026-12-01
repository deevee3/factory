<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Public third-place listings, venue-managed fields included (PRD: tpf_places).
     */
    public function up(): void
    {
        Schema::create('tpf_places', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('type', 60);
            $table->string('cost', 40);
            $table->string('time', 40);
            $table->float('distance_miles');
            $table->string('recurring', 20)->default('Weekly');
            $table->string('neighborhood', 80)->nullable();
            $table->text('description')->nullable();
            $table->boolean('featured')->default(false);
            $table->string('weekly_line', 200)->nullable();
            $table->timestamps();

            $table->index('type');
            $table->index('neighborhood');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tpf_places');
    }
};
