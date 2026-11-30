<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app22_goal_keywords', function (Blueprint $table) {
            $table->id();
            $table->string('keyword')->unique();
            $table->json('action_ids');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app22_goal_keywords');
    }
};
