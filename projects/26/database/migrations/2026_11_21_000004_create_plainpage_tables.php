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
     * PlainPage's own tables (PRD data model), namespaced with the am_
     * prefix inside this app's schema (DB_SCHEMA) in the shared iMac
     * Postgres. In disconnected mode they are created in local SQLite.
     *
     * Day-one seed data is inserted as real rows: the sample plain page
     * and the keyword rules.
     */
    public function up(): void
    {
        Schema::create('am_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeDelete();
            $table->string('slug')->nullable();
            $table->string('title')->default('');
            $table->text('offer')->default('');
            $table->text('audience')->default('');
            $table->text('why')->default('');
            $table->text('proof')->default('');
            $table->text('cta')->default('');
            $table->string('contact')->default('');
            $table->text('brief')->default('');
            $table->string('status')->default('draft'); // draft | published
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('am_rules', function (Blueprint $table) {
            $table->id();
            $table->string('word');
            $table->string('type'); // banned | allowed
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('am_seed_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('offer');
            $table->text('audience');
            $table->text('why');
            $table->text('proof');
            $table->text('cta');
            $table->string('contact');
        });

        Schema::create('am_billing_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('price_cents');
            $table->string('stripe_product_id')->nullable();
            $table->string('stripe_price_id')->nullable();
            $table->boolean('active')->default(true);
        });

        Schema::create('am_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeDelete();
            $table->foreignId('plan_id')->nullable()->constrained('am_billing_plans');
            $table->string('stripe_payment_id')->nullable();
            $table->string('stripe_subscription_id')->nullable();
            $table->string('status')->default('none'); // none | active | cancelled | failed
            $table->timestamp('started_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('last_payment_at')->nullable();
        });

        Schema::create('am_page_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('am_pages')->cascadeDelete();
            $table->timestamp('viewed_at')->useCurrent();
        });

        Schema::create('am_contact_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('am_pages')->cascadeDelete();
            $table->timestamp('clicked_at')->useCurrent();
        });

        Schema::create('am_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('am_pages')->cascadeDelete();
            $table->string('filename');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('am_user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeDelete();
            $table->string('contact_email')->nullable();
            $table->string('billing_status')->default('none');
            $table->timestamps();
        });

        Schema::create('am_page_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('am_pages')->cascadeDelete();
            $table->string('title');
            $table->text('offer');
            $table->text('audience');
            $table->text('why');
            $table->text('proof');
            $table->text('cta');
            $table->string('contact');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('am_copy_review_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('am_pages')->cascadeDelete();
            $table->string('field_name');
            $table->string('banned_word');
            $table->string('suggested_word')->nullable();
            $table->timestamp('reviewed_at')->useCurrent();
        });

        Schema::create('am_stripe_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_type');
            $table->string('stripe_event_id');
            $table->foreignId('user_id')->nullable();
            $table->foreignId('plan_id')->nullable();
            $table->string('status')->nullable();
            $table->timestamp('received_at')->useCurrent();
        });

        $this->seedDayOneData();
    }

    /**
     * Seed the sample plain page and the keyword rules from the PRD.
     */
    protected function seedDayOneData(): void
    {
        if (DB::table('am_rules')->count() === 0) {
            foreach (['revolutionary', 'game-changing', 'unlock', 'scale', 'optimize', 'AI-powered', 'platform', 'solution', 'funnel', 'growth', 'conversion', 'branding', 'premium', 'cutting-edge'] as $word) {
                DB::table('am_rules')->insert(['word' => $word, 'type' => 'banned']);
            }

            foreach (['plain', 'simple', 'direct', 'real', 'person', 'offer', 'service', 'price', 'contact'] as $word) {
                DB::table('am_rules')->insert(['word' => $word, 'type' => 'allowed']);
            }
        }

        if (DB::table('am_seed_pages')->count() === 0) {
            DB::table('am_seed_pages')->insert([
                'title' => 'I build plain pages for makers who hate marketing',
                'offer' => 'A one-page site that sells one service.',
                'audience' => 'Indie makers, consultants, and small businesses.',
                'why' => 'Plain pages feel real; polished pages feel like AI slop.',
                'proof' => 'Built in under 1 hour.',
                'cta' => 'Email me at maya@example.com',
                'contact' => 'maya@example.com',
            ]);
        }

        if (DB::table('am_billing_plans')->count() === 0) {
            DB::table('am_billing_plans')->insert([
                ['name' => 'Free', 'price_cents' => 0, 'active' => true],
                ['name' => 'Template', 'price_cents' => 4900, 'active' => true],
                ['name' => 'Build', 'price_cents' => 29900, 'active' => true],
            ]);

            // Stripe Price IDs come from .env; plans without them stay in the
            // table but checkout is refused until they are set.
            DB::table('am_billing_plans')->where('name', 'Template')->update([
                'stripe_product_id' => config('services.stripe.product_template'),
                'stripe_price_id' => config('services.stripe.price_template'),
            ]);

            DB::table('am_billing_plans')->where('name', 'Build')->update([
                'stripe_product_id' => config('services.stripe.product_build'),
                'stripe_price_id' => config('services.stripe.price_build'),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ([
            'am_stripe_events',
            'am_copy_review_flags',
            'am_page_revisions',
            'am_user_settings',
            'am_exports',
            'am_contact_clicks',
            'am_page_views',
            'am_subscriptions',
            'am_billing_plans',
            'am_seed_pages',
            'am_rules',
            'am_pages',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
