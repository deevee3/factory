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
     * The three tables the core loop reads: the logged loss, the rule tables
     * that turn a loss into a hangover cost and a cooldown recommendation, and
     * the platform fee map. Every rule the app applies lives in these tables
     * (seeded below from the PRD), so the math is data, not hard-coded copy.
     */
    public function up(): void
    {
        Schema::create('hangover_platform_fees', function (Blueprint $table) {
            $table->id();
            $table->string('platform')->unique();
            $table->decimal('fee', 8, 2);
            $table->timestamps();
        });

        Schema::create('hangover_rules', function (Blueprint $table) {
            $table->id();
            $table->string('rule_type');
            $table->string('input_name');
            $table->string('rule_value');
            $table->timestamps();
        });

        Schema::create('hangover_losses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('hangover_users')->cascadeOnDelete();
            $table->decimal('loss_amount', 10, 2);
            $table->string('platform');
            $table->timestamp('loss_time');
            $table->decimal('hours_spent', 5, 2);
            $table->decimal('hourly_value', 8, 2)->nullable();
            $table->decimal('missed_opportunity', 8, 2)->default(0);
            $table->string('emotion');
            $table->timestamps();
        });

        $this->seedRules();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hangover_losses');
        Schema::dropIfExists('hangover_rules');
        Schema::dropIfExists('hangover_platform_fees');
    }

    /**
     * PRD "Rules and seed data": the platform fee map, the cooldown keyword
     * map, the high-risk loss threshold, and the two priority outcomes.
     */
    protected function seedRules(): void
    {
        DB::table('hangover_platform_fees')->insert([
            ['platform' => 'sports betting', 'fee' => 10.00],
            ['platform' => 'crypto', 'fee' => 5.00],
            ['platform' => 'stocks', 'fee' => 2.00],
            ['platform' => 'options', 'fee' => 3.00],
        ]);

        DB::table('hangover_rules')->insert([
            ['rule_type' => 'cooldown_action', 'input_name' => 'anger', 'rule_value' => '24-hour pause + cash out + copyable commitment'],
            ['rule_type' => 'cooldown_action', 'input_name' => 'regret', 'rule_value' => 'deposit-limit due list + 24-hour pause'],
            ['rule_type' => 'cooldown_action', 'input_name' => 'fomo', 'rule_value' => '24-hour pause + no new platform + copyable commitment'],
            ['rule_type' => 'cooldown_action', 'input_name' => 'revenge_trade', 'rule_value' => '24-hour pause + log next trigger + copyable commitment'],
            ['rule_type' => 'priority_threshold', 'input_name' => 'high_risk_loss_amount', 'rule_value' => '100'],
            ['rule_type' => 'priority_action', 'input_name' => 'high_risk', 'rule_value' => '24-hour pause + deposit-limit due list'],
            ['rule_type' => 'priority_action', 'input_name' => 'standard', 'rule_value' => '24-hour pause + copyable commitment'],
        ]);
    }
};
