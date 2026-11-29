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
     * Teams and virtual cards. A team is the unit SpendGate controls: one
     * WorkOS user creates a team, the team owns the cards, requests, receipts,
     * flags, rules, and API keys.
     *
     * spendgate_plan_limits carries the plan spend limits from the PRD:
     * Starter $99/mo covers up to $10,000/mo of agent spend, Growth $299/mo
     * up to $50,000/mo, Enterprise $499/mo above $50,000/mo. The Free plan has
     * no paid plan limit of its own; the $1,000/mo cap below is the standing
     * default for a free team (the PRD's free tier is capped by request count:
     * 10 requests per month).
     *
     * The demo team and its default card `AGENT-001` (budget $500, daily
     * limit $200, max amount $100) are day-one seed rows, so the app has a
     * working ledger the moment `migrate` finishes.
     */
    public function up(): void
    {
        Schema::create('spendgate_teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('spendgate_users')->cascadeOnDelete();
            $table->string('name');
            $table->string('plan')->default('free'); // free | starter | growth | enterprise
            $table->string('billing_status')->default('none'); // none | active | past_due | cancelled
            // The Stripe subscription id Stripe's webhook reports for this team.
            $table->string('stripe_subscription_id')->nullable();
            $table->timestamps();
        });

        Schema::create('spendgate_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('spendgate_teams')->cascadeOnDelete();
            $table->string('card_id');
            $table->string('name')->default('Agent card');
            $table->decimal('monthly_budget', 12, 2)->default(0);
            $table->decimal('remaining_budget', 12, 2)->default(0);
            $table->decimal('daily_limit', 12, 2)->default(0);
            $table->decimal('max_amount', 12, 2)->default(0);
            $table->string('status')->default('active'); // active | suspended
            $table->timestamps();
            $table->unique(['team_id', 'card_id']);
        });

        Schema::create('spendgate_plan_limits', function (Blueprint $table) {
            $table->id();
            $table->string('plan_name')->unique();
            $table->decimal('monthly_limit', 12, 2)->default(0);
            $table->timestamp('created_at');
        });

        foreach ([
            ['free', 1000],
            ['starter', 10000],
            ['growth', 50000],
            ['enterprise', 100000],
        ] as [$plan, $limit]) {
            DB::table('spendgate_plan_limits')->insert([
                'plan_name' => $plan,
                'monthly_limit' => $limit,
                'created_at' => now(),
            ]);
        }

        DB::table('spendgate_teams')->insert([
            'name' => 'SpendGate Sample Team',
            'plan' => 'free',
            'billing_status' => 'none',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // The sample team's card, rules, keywords, and categories are created
        // by the seed migration through the same code path a real team uses.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spendgate_plan_limits');
        Schema::dropIfExists('spendgate_cards');
        Schema::dropIfExists('spendgate_teams');
    }
};
