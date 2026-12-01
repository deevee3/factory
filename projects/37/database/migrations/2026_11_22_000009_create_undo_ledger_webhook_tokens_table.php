<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Webhook intake tokens for paid teams. status is "active" or "revoked";
     * a revoked token stops intake immediately.
     */
    public function up(): void
    {
        Schema::create('undo_ledger_webhook_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('undo_ledger_teams')->cascadeOnDelete();
            $table->string('token');
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('undo_ledger_webhook_tokens');
    }
};
