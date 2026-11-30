<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Per-app Stripe records: the products and prices this app uses, the
     * payment status for each deliverable, and every webhook event Cashier
     * received (for audit and idempotency).
     */
    public function up(): void
    {
        Schema::create('hookline_stripe_products', function (Blueprint $table) {
            $table->id();
            $table->string('stripe_product_id')->nullable();
            $table->string('plan'); // 'standard' | 'premium'
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('hookline_stripe_prices', function (Blueprint $table) {
            $table->id();
            $table->string('stripe_price_id')->nullable();
            $table->integer('amount'); // cents
            $table->string('currency')->default('usd');
            $table->string('plan');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('hookline_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deliverable_id')->nullable()->constrained('hookline_deliverables')->cascadeOnDelete();
            $table->string('stripe_payment_id')->nullable();
            $table->string('stripe_subscription_id')->nullable();
            $table->integer('amount'); // cents
            $table->string('plan'); // 'standard' | 'premium'
            // 'pending' | 'paid' | 'failed' | 'cancelled'
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('hookline_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('stripe_event_id')->nullable();
            $table->string('event_type');
            $table->json('payload');
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        // This app's own Stripe products and prices (PRD Billing table). The
        // Price IDs come from env; until they are set the rows keep the
        // placeholder so the billing page can say checkout is not configured.
        DB::table('hookline_stripe_products')->insert([
            ['stripe_product_id' => config('services.stripe.product_standard'), 'plan' => 'standard', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['stripe_product_id' => config('services.stripe.product_premium'), 'plan' => 'premium', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('hookline_stripe_prices')->insert([
            ['stripe_price_id' => config('services.stripe.price_standard'), 'amount' => 15000, 'currency' => 'usd', 'plan' => 'standard', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['stripe_price_id' => config('services.stripe.price_premium'), 'amount' => 50000, 'currency' => 'usd', 'plan' => 'premium', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $paidDeliverableId = DB::table('hookline_deliverables')->where('paid_status', 'paid')->value('id');

        DB::table('hookline_payments')->insert([
            [
                'deliverable_id' => $paidDeliverableId,
                'stripe_payment_id' => 'seed_invoice_standard_001',
                'stripe_subscription_id' => 'seed_sub_standard_001',
                'amount' => 15000,
                'plan' => 'standard',
                'status' => 'paid',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hookline_webhook_events');
        Schema::dropIfExists('hookline_payments');
        Schema::dropIfExists('hookline_stripe_prices');
        Schema::dropIfExists('hookline_stripe_products');
    }
};
