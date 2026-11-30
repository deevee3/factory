<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * hold_agent_tasks: the job a user wants a human agent to take.
     * status is one of draft, queued, in_progress, needs_user, completed,
     * failed (the PRD's task lifecycle). `needs_user_action` is the thing
     * the agent is waiting on, so the task detail page can name it.
     *
     * hold_agent_transcripts: the lines an agent records while on hold.
     */
    public function up(): void
    {
        Schema::create('hold_agent_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('hold_agent_users')->cascadeOnDelete();
            $table->string('title');
            $table->string('category')->default('other');
            $table->string('provider');
            $table->string('phone_number');
            $table->string('account_number')->nullable();
            $table->text('desired_outcome')->nullable();
            $table->text('constraints')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('draft');
            $table->text('outcome')->nullable();
            $table->text('next_steps')->nullable();
            $table->boolean('needs_user')->default(false);
            $table->string('needs_user_action')->nullable();
            $table->foreignId('assigned_agent_id')->nullable()
                ->constrained('hold_agent_users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('hold_agent_transcripts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('hold_agent_tasks')->cascadeOnDelete();
            $table->text('line');
            $table->timestamp('timestamp');
            $table->foreignId('agent_id')->nullable()
                ->constrained('hold_agent_users')->nullOnDelete();
            $table->timestamps();

            $table->index('task_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hold_agent_transcripts');
        Schema::dropIfExists('hold_agent_tasks');
    }
};
