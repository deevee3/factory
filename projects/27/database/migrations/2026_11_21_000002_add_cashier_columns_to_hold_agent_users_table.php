<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * These columns mirror the ones Cashier publishes with
     * `php artisan vendor:publish --tag="cashier-migrations"`. The kit
     * ships them directly, so factory apps must NOT publish Cashier's
     * migrations on top of them — that would try to create the same
     * columns and tables twice. They live on HoldKeeper's own users
     * table, hold_agent_users.
     */
    public function up(): void
    {
        Schema::table('hold_agent_users', function (Blueprint $table) {
            $table->string('stripe_id')->nullable()->index();
            $table->string('pm_type')->nullable();
            $table->string('pm_last_four', 4)->nullable();
            $table->timestamp('trial_ends_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hold_agent_users', function (Blueprint $table) {
            $table->dropColumn([
                'stripe_id',
                'pm_type',
                'pm_last_four',
                'trial_ends_at',
            ]);
        });
    }
};
