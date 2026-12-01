<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * This app's Stripe products and prices (PRD: tpf_stripe_products).
     */
    public function up(): void
    {
        Schema::create('tpf_stripe_products', function (Blueprint $table) {
            $table->id();
            $table->string('stripe_product_id')->nullable();
            $table->string('stripe_price_id')->nullable();
            $table->string('plan_name', 60)->unique();
            $table->integer('price_cents');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tpf_stripe_products');
    }
};
