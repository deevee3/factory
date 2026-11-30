<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Quarterly review requests (owner notes for paid users), CSV export
     * requests, and the Stripe events the app records so billing status
     * survives a webhook delay.
     */
    public function up(): void
    {
        Schema::create('lobster_reviews', function (Blueprint $table) {
            $table->id(); // review_id
            $table->foreignId('user_id')->constrained('lobster_users')->cascadeOnDelete();
            $table->timestamp('requested_at')->nullable();
            $table->text('owner_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('status')->default('open'); // open | completed
            $table->timestamps();
        });

        Schema::create('lobster_exports', function (Blueprint $table) {
            $table->id(); // export_id
            $table->foreignId('user_id')->constrained('lobster_users')->cascadeOnDelete();
            $table->string('season');
            $table->string('file_name');
            $table->timestamps(); // created_at is the download date the PRD asks for
            $table->integer('download_count')->default(0);
        });

        Schema::create('lobster_billing_events', function (Blueprint $table) {
            $table->id(); // event_id
            $table->string('stripe_event_id')->nullable();
            $table->string('event_type')->nullable(); // customer.subscription.created | updated | deleted | invoice.payment_failed
            $table->foreignId('user_id')->constrained('lobster_users')->cascadeOnDelete();
            $table->string('plan')->nullable(); // free | monthly | season
            $table->string('status'); // active | pending | cancelled | failed
            $table->decimal('amount', 10, 2)->nullable();
            $table->timestamps(); // created_at is the "paid on / failed on" date
            $table->timestamp('next_charge_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lobster_billing_events');
        Schema::dropIfExists('lobster_exports');
        Schema::dropIfExists('lobster_reviews');
    }
};
