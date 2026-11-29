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
     * The rule tables: scoring rules, fraud keywords, and merchant category
     * allow/deny lists. Rows with a NULL team_id are the public defaults the
     * PRD ships on day one; every new team gets a copy of them and can then
     * edit, disable, or delete its own rows.
     */
    public function up(): void
    {
        Schema::create('spendgate_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->nullable()->constrained('spendgate_teams')->cascadeOnDelete();
            // condition_type: amount_over_budget | amount_over_daily_limit |
            //                 denied_category | fraud_keyword |
            //                 amount_over_half_budget | allowed_category
            $table->string('condition_type');
            $table->string('condition_value')->nullable();
            $table->integer('score')->default(0);
            $table->string('action')->default('score'); // score | deny | limit
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('spendgate_keywords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->nullable()->constrained('spendgate_teams')->cascadeOnDelete();
            $table->string('keyword');
            $table->string('type')->default('fraud'); // fraud | allowed | denied
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('spendgate_merchant_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->nullable()->constrained('spendgate_teams')->cascadeOnDelete();
            $table->string('name');
            $table->string('status')->default('allowed'); // allowed | denied
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });

        // Day-one seed: the PRD's scoring table, keyword map, and category lists.
        foreach ([
            ['amount_over_budget', null, 100, 'deny'],
            ['amount_over_daily_limit', '200', 60, 'score'],
            ['denied_category', null, 80, 'score'],
            ['fraud_keyword', null, 40, 'score'],
            ['amount_over_half_budget', '50', 20, 'score'],
            ['allowed_category', null, 0, 'score'],
        ] as [$type, $value, $score, $action]) {
            DB::table('spendgate_rules')->insert([
                'team_id' => null,
                'condition_type' => $type,
                'condition_value' => $value,
                'score' => $score,
                'action' => $action,
                'enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ([
            'gift', 'crypto', 'casino', 'lottery', 'wire', 'cash',
            'prepaid', 'offshore', 'unknown', 'adult', 'gambling',
        ] as $keyword) {
            DB::table('spendgate_keywords')->insert([
                'team_id' => null,
                'keyword' => $keyword,
                'type' => 'fraud',
                'enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ([
            ['software', 'allowed'],
            ['cloud', 'allowed'],
            ['office supplies', 'allowed'],
            ['travel', 'allowed'],
            ['hardware', 'allowed'],
            ['gambling', 'denied'],
            ['crypto', 'denied'],
            ['gift cards', 'denied'],
            ['wire transfer', 'denied'],
            ['cash', 'denied'],
            ['prepaid cards', 'denied'],
            ['adult', 'denied'],
        ] as [$name, $status]) {
            DB::table('spendgate_merchant_categories')->insert([
                'team_id' => null,
                'name' => $name,
                'status' => $status,
                'enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spendgate_merchant_categories');
        Schema::dropIfExists('spendgate_keywords');
        Schema::dropIfExists('spendgate_rules');
    }
};
