<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app22_actions', function (Blueprint $table) {
            $table->id();
            $table->string('neighborhood');
            $table->string('goal_keyword');
            $table->text('action_text');
            $table->string('proof_type'); // timestamp | note | photo
            $table->string('nearby_place')->nullable();
            $table->boolean('is_seed')->default(true);
            $table->boolean('is_pack')->default(false);
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app22_actions');
    }
};
