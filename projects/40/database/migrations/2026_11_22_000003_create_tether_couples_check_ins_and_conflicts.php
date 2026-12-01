<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * tether_couples (the couple profile), tether_check_ins (each partner's
     * daily check-in) and tether_conflicts (conflict-mode entries and the
     * conflict text submitted with a check-in).
     */
    public function up(): void
    {
        Schema::create('tether_couples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('partner_a_name');
            $table->string('partner_b_name');
            $table->string('timezone')->default('UTC');
            $table->string('reminder_time')->default('20:00');
            $table->timestamps();
        });

        Schema::create('tether_check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('couple_id')->constrained('tether_couples')->cascadeOnDelete();
            // 'A' or 'B' — which partner submitted it.
            $table->string('partner');
            $table->date('day');
            $table->unsignedTinyInteger('mood');   // 1-5
            $table->unsignedTinyInteger('stress'); // 1-5
            $table->text('concern')->nullable();
            $table->text('need')->nullable();
            $table->timestamp('created_at')->useCurrent();

            // One check-in per partner per day.
            $table->unique(['couple_id', 'partner', 'day']);
        });

        Schema::create('tether_conflicts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('couple_id')->constrained('tether_couples')->cascadeOnDelete();
            $table->text('issue_text');
            $table->text('partner_a_need')->nullable();
            $table->text('partner_b_need')->nullable();
            $table->text('next_step')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tether_conflicts');
        Schema::dropIfExists('tether_check_ins');
        Schema::dropIfExists('tether_couples');
    }
};
