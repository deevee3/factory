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
     * Org resources and referral path, client invites (the WorkOS sign-in
     * links that expire after 7 days), staff report metadata, and Stripe
     * billing events.
     *
     * The default org resource set for Cincinnati Housing Coalition ships on
     * day one, as the PRD requires.
     */
    public function up(): void
    {
        Schema::create('home_anchor_org_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_id')->constrained('home_anchor_orgs')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('url')->nullable();
            // Paid-org only: the referral path is an Org License feature.
            $table->text('referral_path')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index('org_id');
        });

        Schema::create('home_anchor_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_id')->constrained('home_anchor_orgs')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('home_anchor_clients')->cascadeOnDelete();
            $table->string('email');
            $table->string('status')->default('pending');
            $table->string('token')->unique();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index('org_id');
        });

        Schema::create('home_anchor_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_id')->constrained('home_anchor_orgs')->cascadeOnDelete();
            $table->string('report_name');
            $table->timestamp('generated_at');
            $table->string('csv_path');
            $table->timestamps();
        });

        Schema::create('home_anchor_billing_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_id')->constrained('home_anchor_orgs')->cascadeOnDelete();
            $table->string('stripe_event_id');
            $table->string('event_type');
            $table->integer('amount')->nullable();   // cents, as Stripe reports it
            $table->string('status');
            $table->timestamps();

            $table->index('org_id');
        });

        $orgId = DB::table('home_anchor_orgs')->value('id');

        DB::table('home_anchor_org_resources')->insert([
            [
                'org_id' => $orgId,
                'title' => 'Housing navigation line',
                'description' => 'Call to talk through a lease, a move, or a notice before it becomes a crisis.',
                'url' => 'https://cincinnatihousingcoalition.example/housing-line',
                'referral_path' => 'Ask a caseworker at intake for the Hearthline anchor referral code: CHC-ANCHOR.',
                'published_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'org_id' => $orgId,
                'title' => 'Emergency shelter referral',
                'description' => 'Same-day bed when a place is not stable tonight.',
                'url' => 'https://cincinnatihousingcoalition.example/shelter-referral',
                'referral_path' => null,
                'published_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'org_id' => $orgId,
                'title' => 'Storage and belongings help',
                'description' => 'Closet space and a labeled bin for the things you cannot carry.',
                'url' => 'https://cincinnatihousingcoalition.example/storage',
                'referral_path' => 'Bring the anchor card from your Hearthline home page to the front desk.',
                'published_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('home_anchor_billing_events');
        Schema::dropIfExists('home_anchor_reports');
        Schema::dropIfExists('home_anchor_invites');
        Schema::dropIfExists('home_anchor_org_resources');
    }
};
