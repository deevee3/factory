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
     * Posts and replies. Deal price and deal link are plain nullable text:
     * the PRD is explicit that there is no marketplace, escrow, or payment
     * flow — a deal link is just a link a member chose to share.
     *
     * The five sample posts from the PRD are seeded so the demo room reads
     * like a real room on the first run.
     */
    public function up(): void
    {
        Schema::create('den_rooms_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('den_rooms_rooms')->cascadeOnDelete();
            $table->foreignId('author_user_id')->nullable()->constrained('den_rooms_users')->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->string('deal_price')->nullable();
            $table->string('deal_link')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('den_rooms_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('den_rooms_posts')->cascadeOnDelete();
            $table->foreignId('author_user_id')->nullable()->constrained('den_rooms_users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('created_at')->nullable();
        });

        $roomId = DB::table('den_rooms_rooms')->where('invite_code', 'DEN-DEALS-2026')->value('id');

        foreach ([
            ['Best local coffee shop for quiet work?', 'Looking for a place with good coffee, low noise, and no laptop ban.', null, null],
            ['Deal: used kayak for $180', 'Nearby seller has a used kayak for $180. Good for weekend fishing.', '$180', 'https://example.com/kayak'],
            ['Recommendation: small private Discord alternative?', 'What tools feel quieter than public feeds for trusted groups?', null, null],
            ['Question: who has a spare projector?', 'Need one for a small private meeting this week.', null, null],
            ['Deal: $120 for a used bike rack', 'Seller is local and can meet at a public parking lot.', '$120', 'https://example.com/bike-rack'],
        ] as [$title, $body, $price, $link]) {
            DB::table('den_rooms_posts')->insert([
                'room_id' => $roomId,
                'title' => $title,
                'body' => $body,
                'deal_price' => $price,
                'deal_link' => $link,
                'created_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('den_rooms_replies');
        Schema::dropIfExists('den_rooms_posts');
    }
};
