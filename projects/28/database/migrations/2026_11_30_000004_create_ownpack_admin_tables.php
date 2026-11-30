<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Admin audit trail, app roles, and this app's Stripe product mapping.
     */
    public function up(): void
    {
        Schema::create('ownpack_admin_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('action');
            $table->integer('target_id')->nullable();
            $table->string('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('ownpack_user_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role')->default('buyer'); // buyer | admin
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('ownpack_stripe_products', function (Blueprint $table) {
            $table->id();
            $table->string('stripe_product_id')->nullable();
            $table->string('stripe_price_id')->nullable();
            $table->foreignId('app_product_id')->constrained('ownpack_products')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ownpack_stripe_products');
        Schema::dropIfExists('ownpack_user_roles');
        Schema::dropIfExists('ownpack_admin_actions');
    }
};
