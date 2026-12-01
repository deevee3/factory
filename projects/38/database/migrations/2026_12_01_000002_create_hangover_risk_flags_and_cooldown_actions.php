<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The two tables the core loop writes: the risk flag calculated from the
     * user's logged losses in the last 7 days, and the cooldown action the
     * user chose (with the moment they marked it complete).
     */
    public function up(): void
    {
        Schema::create('hangover_risk_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('hangover_users')->cascadeOnDelete();
            $table->string('flag_type');
            $table->timestamp('calculated_at');
            $table->timestamps();
        });

        Schema::create('hangover_cooldown_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('hangover_users')->cascadeOnDelete();
            $table->foreignId('loss_id')->constrained('hangover_losses')->cascadeOnDelete();
            $table->string('action_type');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hangover_cooldown_actions');
        Schema::dropIfExists('hangover_risk_flags');
    }
};
