<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The generated exit plan and the proof artifact the reviewer will look at.
     * A plan starts as a 'draft'; Stripe payment flips it to 'unlocked'.
     */
    public function up(): void
    {
        Schema::create('exit_ramp_exit_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_id')->constrained('exit_ramp_audits')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('exit_ramp_users')->cascadeOnDelete();
            $table->string('deliverable')->nullable();
            $table->string('skill')->nullable();
            $table->string('role')->nullable();
            $table->text('summary')->nullable();
            // 'draft' or 'unlocked'.
            $table->string('status')->default('draft');
            $table->timestamp('unlocked_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['user_id', 'status']);
        });

        Schema::create('exit_ramp_artifacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('exit_ramp_users')->cascadeOnDelete();
            $table->foreignId('exit_plan_id')->nullable()->constrained('exit_ramp_exit_plans')->cascadeOnDelete();
            $table->string('title');
            $table->string('type')->nullable();
            $table->text('description')->nullable();
            $table->string('url')->nullable();
            // 'draft', 'submitted', 'accepted', 'complete'.
            $table->string('status')->default('draft');
            $table->timestamp('created_at')->nullable();
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exit_ramp_artifacts');
        Schema::dropIfExists('exit_ramp_exit_plans');
    }
};
