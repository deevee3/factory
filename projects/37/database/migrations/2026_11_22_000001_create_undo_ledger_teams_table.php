<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A team is the unit of access for UndoLedger: every action, audit event,
     * webhook token, rule override and billing plan belongs to one team.
     * plan is "free_demo" or "paid_pilot" (set by the Stripe webhook).
     */
    public function up(): void
    {
        Schema::create('undo_ledger_teams', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('stripe_customer_id')->nullable();
            $table->string('plan')->default('free_demo');
            $table->string('webhook_token')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('undo_ledger_teams');
    }
};
