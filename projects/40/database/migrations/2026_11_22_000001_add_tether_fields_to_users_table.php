<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The kit's `users` table is Tether's user record (PRD's `tether_users`):
     * it holds the WorkOS identity (workos_id = PRD's workos_user_id),
     * Cashier's Stripe customer id (stripe_id = PRD's stripe_customer_id),
     * and the plan/role fields the app gates pages on.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // 'user' or 'staff'. Staff alone can open the admin review page.
            $table->string('role')->default('user');

            // 'free' or 'pilot'. Set from the Stripe subscription state.
            $table->string('plan')->default('free');

            // Mirrors the Stripe subscription state: none, active, past_due, canceled.
            $table->string('subscription_status')->default('none');

            // When the current paid period ends (used for the billing notice).
            $table->timestamp('subscription_expires_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'plan',
                'subscription_status',
                'subscription_expires_at',
            ]);
        });
    }
};
