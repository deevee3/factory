<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * careloop_workspaces: one caregiving household per signed-in user
     * (PRD data model).
     */
    public function up(): void
    {
        Schema::create('careloop_workspaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('parent_name')->default('Mother');
            $table->string('workspace_name')->default('Family care');
            $table->timestamps();

            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('careloop_workspaces');
    }
};
