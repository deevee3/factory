<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * careloop_appointments: provider visits, follow-ups, and their status.
     */
    public function up(): void
    {
        Schema::create('careloop_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('careloop_workspaces')->onDelete('cascade');
            $table->string('provider');
            $table->date('date');
            $table->string('time')->nullable(); // e.g. "09:30"
            $table->string('location')->nullable();
            $table->string('status')->default('open'); // open | done
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('careloop_appointments');
    }
};
