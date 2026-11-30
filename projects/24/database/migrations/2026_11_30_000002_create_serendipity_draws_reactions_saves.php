<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The discovery loop, stored in the shared database: every draw attempt,
     * the cards it returned, the user's reactions, and the saved cards.
     * Nothing about the loop lives only in the browser.
     */
    public function up(): void
    {
        Schema::create('serendipity_draws', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('serendipity_users')->cascadeOnDelete();
            $table->text('prompt');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('serendipity_draw_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draw_id')->constrained('serendipity_draws')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('serendipity_items')->cascadeOnDelete();
            $table->integer('position');
            $table->string('category');
            $table->timestamp('created_at')->useCurrent();

            $table->index('draw_id');
        });

        Schema::create('serendipity_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('serendipity_users')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('serendipity_items')->cascadeOnDelete();
            // 'interesting', 'not_for_me', or 'save'.
            $table->string('reaction');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'reaction']);
        });

        Schema::create('serendipity_saved_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('serendipity_users')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('serendipity_items')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'item_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('serendipity_saved_items');
        Schema::dropIfExists('serendipity_reactions');
        Schema::dropIfExists('serendipity_draw_cards');
        Schema::dropIfExists('serendipity_draws');
    }
};
