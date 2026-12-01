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
     * The paid-user tables: the deposit-limit due list, the weekly review
     * snapshot, and the Stripe billing audit trail. Then the day-one seed
     * data from the PRD: Marcus, his losses, his calculated risk flag, the
     * 24-hour pause he completed, and his sample weekly review.
     */
    public function up(): void
    {
        Schema::create('hangover_deposit_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('hangover_users')->cascadeOnDelete();
            $table->decimal('limit_amount', 10, 2);
            $table->date('due_date');
            $table->string('status')->default('due');
            $table->timestamps();
        });

        Schema::create('hangover_weekly_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('hangover_users')->cascadeOnDelete();
            $table->date('week_start');
            $table->decimal('total_loss', 10, 2);
            $table->integer('completed_pauses')->default(0);
            $table->integer('overdue_limits')->default(0);
            $table->timestamps();
        });

        Schema::create('hangover_billing_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('hangover_users')->cascadeOnDelete();
            $table->string('stripe_event_type');
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('status');
            $table->timestamps();
        });

        $this->seedMarcus();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hangover_billing_events');
        Schema::dropIfExists('hangover_weekly_reviews');
        Schema::dropIfExists('hangover_deposit_limits');
    }

    /**
     * Day-one seed data (PRD): Marcus, 24, sports bettor, the named user who
     * pays $9/mo. Two logged losses in the last 7 days, so the risk rule
     * calculates "High repeat-loss risk" and the priority rule recommends
     * "24-hour pause + deposit-limit due list". The $120 sports-betting log
     * costs 120 + 10 + (3 x 25) + 50 = $255 under the PRD formula (the PRD
     * summary table prints $215 for the same row).
     *
     * Marcus is seeded as a paying account (plan=recovery) with a Stripe customer
     * id, because the PRD's day-one acceptance criteria are the paid pages: the
     * full logbook, the deposit-limit due list, and the weekly review. The Stripe
     * id is what lets a Stripe webhook find him; with no id, subscription events
     * from Stripe would match no user.
     */
    protected function seedMarcus(): void
    {
        if (DB::table('hangover_users')->where('email', 'marcus@example.com')->exists()) {
            return;
        }

        $userId = DB::table('hangover_users')->insertGetId([
            'workos_user_id' => 'workos_marcus_seed',
            'email' => 'marcus@example.com',
            'display_name' => 'Marcus',
            'hourly_value' => 25.00,
            'plan' => 'recovery',
            'stripe_id' => 'cus_hangover_marcus',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $earlierLoss = DB::table('hangover_losses')->insertGetId([
            'user_id' => $userId,
            'loss_amount' => 60.00,
            'platform' => 'crypto',
            'loss_time' => now()->subDays(3),
            'hours_spent' => 2.00,
            'hourly_value' => 25.00,
            'missed_opportunity' => 0.00,
            'emotion' => 'regret',
            'created_at' => now()->subDays(3),
            'updated_at' => now()->subDays(3),
        ]);

        $latestLoss = DB::table('hangover_losses')->insertGetId([
            'user_id' => $userId,
            'loss_amount' => 120.00,
            'platform' => 'sports betting',
            'loss_time' => now(),
            'hours_spent' => 3.00,
            'hourly_value' => 25.00,
            'missed_opportunity' => 50.00,
            'emotion' => 'anger',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('hangover_risk_flags')->insert([
            'user_id' => $userId,
            'flag_type' => 'high_repeat_loss',
            'calculated_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('hangover_cooldown_actions')->insert([
            'user_id' => $userId,
            'loss_id' => $latestLoss,
            'action_type' => 'pause',
            'completed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('hangover_deposit_limits')->insert([
            'user_id' => $userId,
            'limit_amount' => 50.00,
            'due_date' => now()->addDays(2)->toDateString(),
            'status' => 'due',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('hangover_weekly_reviews')->insert([
            'user_id' => $userId,
            'week_start' => now()->startOfWeek()->toDateString(),
            'total_loss' => 180.00,
            'completed_pauses' => 1,
            'overdue_limits' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
