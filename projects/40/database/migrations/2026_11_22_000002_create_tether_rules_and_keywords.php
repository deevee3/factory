<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * tether_rules holds the pattern rules the engine reads (PRD "Rules and
     * seed data"), and tether_keywords holds the conflict keyword map. Both
     * are database tables rather than hard-coded page logic, so the rules can
     * be changed without touching the code.
     */
    public function up(): void
    {
        Schema::create('tether_rules', function (Blueprint $table) {
            $table->id();
            // JSON condition, e.g. {"type":"stress_streak","partner":"A","threshold":4,"days":3}
            $table->json('condition_json');
            $table->string('action_type');
            $table->text('action_text');
            $table->integer('priority')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('tether_keywords', function (Blueprint $table) {
            $table->id();
            $table->string('keyword');
            // High conflict risk, connection risk, boundary risk, ...
            $table->string('risk_type');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tether_keywords');
        Schema::dropIfExists('tether_rules');
    }
};
