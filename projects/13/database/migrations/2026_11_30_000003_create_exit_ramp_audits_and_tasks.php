<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * One audit per user per week, and the task rows that make it up. The
     * audit row stores the computed fake-work score and the top patterns so
     * the dashboard and history pages read stored values instead of
     * recomputing.
     */
    public function up(): void
    {
        Schema::create('exit_ramp_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('exit_ramp_users')->cascadeOnDelete();
            $table->date('week_start')->nullable();
            // 'draft' until Save computes the score, then 'scored'.
            $table->string('status')->default('draft');
            $table->decimal('fake_work_score', 5, 2)->nullable();
            $table->text('top_patterns_json')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('exit_ramp_audit_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained('exit_ramp_audits')->cascadeOnDelete();
            $table->integer('day');
            $table->text('task_text');
            // real | theater | unclear
            $table->string('category')->default('unclear');
            $table->string('pattern')->nullable();
            $table->decimal('score', 4, 2)->default(0);
            $table->timestamp('created_at')->nullable();
            $table->index('audit_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exit_ramp_audit_tasks');
        Schema::dropIfExists('exit_ramp_audits');
    }
};
