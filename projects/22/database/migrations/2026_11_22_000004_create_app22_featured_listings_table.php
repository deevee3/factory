<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app22_featured_listings', function (Blueprint $table) {
            $table->id();
            $table->string('business_name');
            $table->string('neighborhood');
            $table->text('action_text');
            $table->string('proof_type'); // timestamp | note | photo
            $table->string('nearby_place')->nullable();
            $table->string('promo_code')->nullable()->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('stripe_subscription_id')->nullable();
            $table->enum('status', ['draft', 'active', 'inactive', 'failed'])->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app22_featured_listings');
    }
};
