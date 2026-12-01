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
     * Saved calculator results and Stripe purchases. The sample calculation
     * ($5,000 project, $300 expenses, $1,000 target profit, 20 hours =
     * $210/hr) is the PRD's seed row and the dataset the tests use.
     */
    public function up(): void
    {
        Schema::create('toolrank_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('toolrank_users')->cascadeOnDelete();
            $table->decimal('project_value', 12, 2);
            $table->decimal('expenses', 12, 2);
            $table->decimal('target_profit', 12, 2);
            $table->decimal('estimated_hours', 10, 2);
            $table->decimal('hourly_rate', 12, 2)->nullable();
            $table->boolean('valid')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('toolrank_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('toolrank_users')->cascadeOnDelete();
            $table->string('stripe_order_id')->nullable();
            // 'template_pack' or 'rate_review' — ToolRank's own Stripe products.
            $table->string('product');
            // The review slot this order is for, reserved when checkout starts.
            $table->unsignedBigInteger('slot_id')->nullable();
            $table->decimal('amount', 10, 2);
            // pending (checkout started, no payment yet), paid, failed, cancelled.
            $table->string('status')->default('pending');
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        // Seed: Maya, the PRD's first named customer, and the PRD sample
        // dataset. The PRD states the result as "$210/hr", but its own rule
        // — (project value - expenses - target profit) / hours — gives
        // (5000 - 300 - 1000) / 20 = 185. The stored row uses the value the
        // rule actually produces, so the seed and the calculator never
        // disagree.
        $maya = DB::table('toolrank_users')->insert([
            'name' => 'Maya (sample)',
            'email' => 'maya@example.com',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('toolrank_calculations')->insert([
            'user_id' => (int) $maya,
            'project_value' => 5000.00,
            'expenses' => 300.00,
            'target_profit' => 1000.00,
            'estimated_hours' => 20,
            'hourly_rate' => 185.00,
            'valid' => true,
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('toolrank_orders');
        Schema::dropIfExists('toolrank_calculations');
    }
};
