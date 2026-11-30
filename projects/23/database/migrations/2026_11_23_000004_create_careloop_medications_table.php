<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * careloop_medications: medication schedule and refill due dates.
     */
    public function up(): void
    {
        Schema::create('careloop_medications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('careloop_workspaces')->onDelete('cascade');
            $table->string('medication_name');
            $table->string('dose')->nullable();
            $table->string('frequency')->nullable();
            $table->date('refill_due_date')->nullable();
            $table->string('status')->default('open'); // open | done
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'refill_due_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('careloop_medications');
    }
};
