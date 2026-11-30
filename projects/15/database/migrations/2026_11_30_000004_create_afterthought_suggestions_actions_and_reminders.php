<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * PRD data model: afterthought_suggestions (generated proactive suggestions
     * and their status), afterthought_actions (the action log for accepted,
     * edited, ignored, snoozed, imported and reminder actions), and
     * afterthought_reminders (scheduled reminder actions for accepted suggestions).
     */
    public function up(): void
    {
        Schema::create('afterthought_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('afterthought_users')->cascadeOnDelete();
            $table->foreignId('rule_id')->nullable()->constrained('afterthought_rules')->cascadeOnDelete();
            $table->string('signal');
            $table->integer('score')->default(0);
            $table->string('title');
            $table->text('body');
            $table->string('status')->default('open'); // open | accepted | edited | ignored | snoozed
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('snoozed_until')->nullable();
            $table->timestamps(); // created_at + updated_at

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'score']);
        });

        Schema::create('afterthought_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('afterthought_users')->cascadeOnDelete();
            $table->foreignId('suggestion_id')->nullable()->constrained('afterthought_suggestions')->cascadeOnDelete();
            $table->string('action_type'); // accept | edit | ignore | snooze | import | reminder | task | export
            $table->json('payload')->nullable();
            $table->string('status');
            $table->timestamps();

            $table->index(['user_id', 'action_type']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('afterthought_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('afterthought_users')->cascadeOnDelete();
            $table->foreignId('suggestion_id')->nullable()->constrained('afterthought_suggestions')->cascadeOnDelete();
            $table->timestamp('due_at');
            $table->string('message');
            $table->string('status')->default('scheduled'); // scheduled | overdue | snoozed | completed
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('afterthought_reminders');
        Schema::dropIfExists('afterthought_actions');
        Schema::dropIfExists('afterthought_suggestions');
    }
};
