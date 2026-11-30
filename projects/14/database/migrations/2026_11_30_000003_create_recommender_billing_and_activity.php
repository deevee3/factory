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
     * Billing state this app keeps alongside Cashier's own tables: the plan
     * status per user, the access grants Stripe pays for (one pick, or
     * unlimited while the subscription is active), the invoice trail, and an
     * audit log of every ask, answer, rating and billing change.
     */
    public function up(): void
    {
        Schema::create('recommender_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('recommender_users')->cascadeOnDelete();
            $table->string('plan'); // 'single' or 'unlimited'
            $table->string('status')->default('pending'); // pending | active | canceled
            $table->string('stripe_customer_id')->nullable();
            $table->string('stripe_subscription_id')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('recommender_access_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('recommender_users')->cascadeOnDelete();
            $table->string('grant_type'); // 'single' (one ask) or 'unlimited'
            $table->integer('amount'); // cents charged for the grant
            $table->string('stripe_payment_id')->nullable();
            $table->string('status')->default('active'); // active | spent | expired
            $table->timestamps();
            $table->timestamp('expires_at')->nullable();

            $table->index(['user_id', 'status']);
        });

        Schema::create('recommender_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('recommender_users')->cascadeOnDelete();
            $table->string('stripe_invoice_id')->nullable();
            $table->integer('amount'); // cents
            $table->string('status')->default('open'); // open | paid
            $table->timestamps();
        });

        Schema::create('recommender_activity_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('recommender_users')->cascadeOnDelete();
            $table->string('action');
            $table->foreignId('request_id')->nullable()->constrained('recommender_requests')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'action']);
        });

        // Day-one audit entry so the log is not empty on the first run.
        DB::table('recommender_activity_log')->insert([
            'user_id' => null,
            'action' => 'seed:recommendations',
            'request_id' => null,
            'created_at' => now()->toDateTimeString(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recommender_activity_log');
        Schema::dropIfExists('recommender_invoices');
        Schema::dropIfExists('recommender_access_grants');
        Schema::dropIfExists('recommender_subscriptions');
    }
};
