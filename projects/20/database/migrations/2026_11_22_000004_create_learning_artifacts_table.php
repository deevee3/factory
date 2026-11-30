<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * review_status starts as 'submitted' and becomes 'reviewed' when a
     * reviewer saves feedback (paying learners only).
     */
    public function up(): void
    {
        Schema::create('learning_artifacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_sprint_id')->constrained('learning_user_sprints')->cascadeOnDelete();
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->string('review_status')->default('submitted');
            $table->timestamps();

            $table->index(['user_sprint_id', 'review_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_artifacts');
    }
};
