<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stripe plan history per team. The Cashier webhook writes these rows:
     * a subscription created starts a pilot row, a cancellation or a failed
     * payment after the grace period closes it.
     */
    public function up(): void
    {
        Schema::create('undo_ledger_billing_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('undo_ledger_teams')->cascadeOnDelete();
            $table->string('stripe_product_id')->nullable();
            $table->string('stripe_price_id')->nullable();
            $table->string('plan_name');
            $table->string('status')->default('active'); // active | cancelled | expired
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('undo_ledger_billing_plans');
    }
};
