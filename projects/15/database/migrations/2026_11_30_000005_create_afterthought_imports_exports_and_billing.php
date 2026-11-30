<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * PRD data model: afterthought_imports (import audit and validation results),
     * afterthought_exports (export audit for suggestion/action history), and
     * afterthought_billing_subscriptions (Stripe subscription state per app).
     *
     * The uploaded file content is stored in the row (raw_content) so "Retry
     * import" reprocesses the stored file without writing anything to disk.
     */
    public function up(): void
    {
        Schema::create('afterthought_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('afterthought_users')->cascadeOnDelete();
            $table->string('file_name');
            $table->string('file_type'); // csv | json | ics
            $table->string('source_type'); // inbox | calendar | tasks
            $table->integer('rows_imported')->default(0);
            $table->string('status')->default('stored'); // stored | imported | failed
            $table->text('raw_content')->nullable();
            $table->text('error')->nullable();
            $table->timestamps(); // created_at + updated_at

            $table->index(['user_id', 'status']);
        });

        Schema::create('afterthought_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('afterthought_users')->cascadeOnDelete();
            $table->string('file_name');
            $table->string('file_type');
            $table->integer('rows_exported')->default(0);
            $table->timestamps();
        });

        Schema::create('afterthought_billing_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('afterthought_users')->cascadeOnDelete();
            $table->string('stripe_customer_id')->nullable();
            $table->string('stripe_subscription_id')->nullable();
            $table->string('plan')->default('free');
            $table->string('status')->default('none'); // none | active | canceled | past_due | incomplete
            $table->timestamp('current_period_end')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('afterthought_billing_subscriptions');
        Schema::dropIfExists('afterthought_exports');
        Schema::dropIfExists('afterthought_imports');
    }
};
