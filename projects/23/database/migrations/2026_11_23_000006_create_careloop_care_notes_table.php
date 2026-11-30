<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * careloop_care_notes: care notes and observations for a household.
     */
    public function up(): void
    {
        Schema::create('careloop_care_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('careloop_workspaces')->onDelete('cascade');
            $table->text('body');
            $table->timestamps();

            $table->index('workspace_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('careloop_care_notes');
    }
};
