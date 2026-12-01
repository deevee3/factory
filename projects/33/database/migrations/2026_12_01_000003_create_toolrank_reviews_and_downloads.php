<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Rate review bookings, the slots they are booked from, and the download
     * log for the paid template pack. Three review slots are seeded so the
     * booking page has real choices on day one.
     */
    public function up(): void
    {
        Schema::create('toolrank_review_slots', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('time');
            // open, booked, closed.
            $table->string('status')->default('open');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('toolrank_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('toolrank_users')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('toolrank_orders')->cascadeOnDelete();
            $table->foreignId('slot_id')->constrained('toolrank_review_slots')->cascadeOnDelete();
            // pending (paid, not scheduled), scheduled, completed, cancelled.
            $table->string('status')->default('pending');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('toolrank_template_downloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('toolrank_users')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('toolrank_orders')->cascadeOnDelete();
            $table->string('file_name');
            $table->timestamp('downloaded_at')->useCurrent();

            // One row per user + order + file: repeat downloads are not counted twice.
            $table->unique(['user_id', 'order_id', 'file_name']);
        });

        foreach ([
            ['2026-12-02', '09:00'],
            ['2026-12-03', '14:00'],
            ['2026-12-04', '11:00'],
        ] as [$date, $time]) {
            DB::table('toolrank_review_slots')->insert([
                'date' => $date,
                'time' => $time,
                'status' => 'open',
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('toolrank_template_downloads');
        Schema::dropIfExists('toolrank_reviews');
        Schema::dropIfExists('toolrank_review_slots');
    }
};
