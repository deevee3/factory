<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The filter keyword map the landing chips read (PRD: tpf_place_rules).
     */
    public function up(): void
    {
        Schema::create('tpf_place_rules', function (Blueprint $table) {
            $table->id();
            $table->string('keyword', 40)->unique();
            $table->string('filter_type', 40);
            $table->string('filter_value', 200);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tpf_place_rules');
    }
};
