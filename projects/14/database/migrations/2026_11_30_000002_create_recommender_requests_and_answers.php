<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The ask loop: a paid user submits a request, the curator answers with
     * one pick, the user rates it, and the curator can leave notes along the
     * way. Statuses: 'draft' (saved without paid access), 'pending' (paid and
     * waiting for the curator), 'answered', 'rated'.
     */
    public function up(): void
    {
        Schema::create('recommender_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('recommender_users')->cascadeOnDelete();
            $table->string('city');
            $table->string('occasion');
            $table->string('budget_band');
            $table->string('vibe');
            $table->string('dietary_need');
            $table->string('time_available');
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->timestamp('answered_at')->nullable();

            $table->index(['user_id', 'status']);
            $table->index(['city', 'occasion']);
        });

        Schema::create('recommender_picks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('recommender_requests')->cascadeOnDelete();
            $table->string('pick_name');
            $table->text('reason');
            $table->foreignId('source_recommendation_id')->nullable()
                ->constrained('recommender_recommendations')->cascadeOnDelete();
            $table->foreignId('curator_id')->constrained('recommender_curators')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('recommender_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('recommender_requests')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('recommender_users')->cascadeOnDelete();
            $table->string('rating'); // 'yes' or 'no'
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->index(['request_id', 'rating']);
        });

        Schema::create('recommender_curator_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('recommender_requests')->cascadeOnDelete();
            $table->foreignId('curator_id')->constrained('recommender_curators')->cascadeOnDelete();
            $table->text('note');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recommender_curator_notes');
        Schema::dropIfExists('recommender_ratings');
        Schema::dropIfExists('recommender_picks');
        Schema::dropIfExists('recommender_requests');
    }
};
