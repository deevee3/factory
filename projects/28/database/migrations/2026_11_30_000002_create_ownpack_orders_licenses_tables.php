<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stripe order mirror, issued licenses, and pilot sign-ups.
     */
    public function up(): void
    {
        Schema::create('ownpack_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('ownpack_products')->cascadeOnDelete();
            $table->string('stripe_payment_intent_id')->nullable();
            $table->string('stripe_order_id')->nullable();
            $table->integer('amount_cents');
            $table->string('status')->default('pending'); // pending | paid | failed | refunded
            $table->timestamps();
        });

        Schema::create('ownpack_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('ownpack_products')->cascadeOnDelete();
            $table->string('license_key')->unique();
            $table->string('status')->default('active'); // active | revoked | refunded
            $table->timestamp('issued_at')->useCurrent();
            $table->timestamp('revoked_at')->nullable();
            $table->string('download_token')->unique();
        });

        Schema::create('ownpack_pilot_signups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->integer('amount_cents');
            $table->string('status')->default('pending'); // pending | paid | refunded
            $table->string('stripe_payment_intent_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ownpack_pilot_signups');
        Schema::dropIfExists('ownpack_licenses');
        Schema::dropIfExists('ownpack_orders');
    }
};
