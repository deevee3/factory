<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * careloop_helpers: named family helpers that tasks can be assigned to.
     */
    public function up(): void
    {
        Schema::create('careloop_helpers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('careloop_workspaces')->onDelete('cascade');
            $table->string('name');
            $table->string('role')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();

            $table->index('workspace_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('careloop_helpers');
    }
};
