<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Stripe pack purchases. The row is created when Checkout starts
     * (status pending); Stripe's webhook fills in the payment intent id and
     * sets status paid / failed / refunded, which is what unlocks or revokes
     * the pack.
     */
    public function up(): void
    {
        Schema::create('attention_repair_pack_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('attention_repair_users')->cascadeOnDelete();
            $table->string('stripe_payment_intent_id')->nullable();
            $table->integer('amount_cents');
            $table->string('status')->default('pending');
            $table->timestamp('purchased_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attention_repair_pack_purchases');
    }
};
