<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Focus sessions (the core loop: start, log distractions, end with a
     * saved reflection) and the per-user preferences that shape the next
     * session. Both are stored server-side; the browser only holds the
     * transient timer while a session is open.
     */
    public function up(): void
    {
        Schema::create('attention_repair_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('attention_repair_users')->cascadeOnDelete();
            $table->foreignId('content_type_id')->nullable()->constrained('attention_repair_content_types')->nullOnDelete();
            $table->integer('duration_seconds');
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->integer('elapsed_seconds')->default(0);
            $table->integer('distraction_count')->default(0);
            $table->boolean('completed')->default(false);
            $table->text('reflection')->nullable();
            $table->foreignId('pack_item_id')->nullable()->constrained('attention_repair_pack_items')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'started_at']);
            $table->index(['user_id', 'completed']);
        });

        Schema::create('attention_repair_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('attention_repair_users')->cascadeOnDelete();
            $table->foreignId('default_content_type_id')->nullable()->constrained('attention_repair_content_types')->nullOnDelete();
            $table->integer('default_duration_minutes')->nullable();
            $table->string('distraction_label_1')->default('I checked my phone');
            $table->string('distraction_label_2')->default('I got distracted');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attention_repair_settings');
        Schema::dropIfExists('attention_repair_sessions');
    }
};
