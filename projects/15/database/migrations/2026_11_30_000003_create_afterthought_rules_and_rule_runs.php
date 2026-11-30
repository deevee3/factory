<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * PRD data model: afterthought_rules (proactive rule definitions, including
     * the keyword map) and afterthought_rule_runs (rule execution audit).
     */
    public function up(): void
    {
        Schema::create('afterthought_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('afterthought_users')->cascadeOnDelete();
            $table->string('name');
            $table->string('signal');
            $table->integer('score')->default(0);
            $table->string('suggestion');
            $table->string('status_after_accept');
            // Keyword map, e.g. {"any_of":["invoice","overdue"],"sources":["inbox","tasks"]}
            $table->json('keyword_map');
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'enabled']);
        });

        Schema::create('afterthought_rule_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('afterthought_users')->cascadeOnDelete();
            $table->foreignId('rule_id')->constrained('afterthought_rules')->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->string('status')->default('completed');
            $table->integer('suggestions_created')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'started_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('afterthought_rule_runs');
        Schema::dropIfExists('afterthought_rules');
    }
};
