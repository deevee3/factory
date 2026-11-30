<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Gear issues, market price entries, and the recommendation rows the rule
     * engine writes for every saved trip.
     */
    public function up(): void
    {
        Schema::create('lobster_gear_issues', function (Blueprint $table) {
            $table->id(); // gear_issue_id
            $table->foreignId('trip_id')->constrained('lobster_trips')->cascadeOnDelete();
            $table->string('issue_type'); // trap_leak | bait_shortage | ...
            $table->string('severity')->default('medium'); // low | medium | high
            $table->timestamp('fixed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['trip_id', 'fixed_at']);
        });

        Schema::create('lobster_market_prices', function (Blueprint $table) {
            $table->id(); // price_id
            $table->foreignId('trip_id')->constrained('lobster_trips')->cascadeOnDelete();
            $table->decimal('price_per_lb', 8, 2);
            $table->string('source_note')->nullable();
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('lobster_recommendations', function (Blueprint $table) {
            $table->id(); // recommendation_id
            $table->foreignId('trip_id')->constrained('lobster_trips')->cascadeOnDelete();
            $table->foreignId('rule_id')->nullable()->constrained('lobster_rules')->cascadeOnDelete();
            $table->text('recommendation_text');
            $table->string('risk_warning')->nullable();
            $table->integer('estimated_savings')->default(0);
            $table->timestamps();
            $table->boolean('shown_on_dashboard')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lobster_recommendations');
        Schema::dropIfExists('lobster_market_prices');
        Schema::dropIfExists('lobster_gear_issues');
    }
};
