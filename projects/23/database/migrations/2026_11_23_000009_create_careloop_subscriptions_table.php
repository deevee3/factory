<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * careloop_subscriptions: the plan status CareLoop reads to decide which
     * features are unlocked. Cashier keeps its own subscription rows; this
     * table is the app-facing plan state (PRD data model).
     */
    public function up(): void
    {
        Schema::create('careloop_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('careloop_users')->onDelete('cascade');
            $table->string('stripe_subscription_id')->nullable();
            $table->string('stripe_customer_id')->nullable();
            $table->string('plan')->default('free'); // free | family | setup
            $table->string('status')->default('none'); // none | pending | active | past_due | cancelled
            $table->timestamps();

            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('careloop_subscriptions');
    }
};
