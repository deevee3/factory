<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * AdLoop's tables (PRD data model), all namespaced app_31_*. In the shared
     * iMac Postgres they also sit inside this app's own schema (DB_SCHEMA),
     * so nothing here can collide with another factory app.
     */
    public function up(): void
    {
        Schema::create('app_31_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->references('id')->on('app_31_users');
            $table->string('name');
            $table->decimal('price', 10, 2)->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('app_31_ad_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->references('id')->on('app_31_users');
            $table->string('account_name');
            $table->string('source')->default('csv');
            $table->timestamp('imported_at')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
        });

        Schema::create('app_31_ad_creatives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ad_account_id')->nullable()->references('id')->on('app_31_ad_accounts');
            $table->foreignId('user_id')->nullable()->references('id')->on('app_31_users');
            $table->string('winner_id');
            $table->string('product_angle')->nullable();
            $table->string('hook');
            $table->string('body');
            $table->string('cta')->nullable();
            $table->string('format')->default('Static image');
            $table->unsignedInteger('active_days')->nullable();
            $table->string('source_rule')->nullable();
            $table->timestamps();
        });

        Schema::create('app_31_brief_packs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->references('id')->on('app_31_users');
            $table->foreignId('product_id')->nullable()->references('id')->on('app_31_products');
            $table->foreignId('winner_id')->nullable()->references('id')->on('app_31_ad_creatives');
            $table->date('week_start');
            $table->unsignedInteger('target_count');
            $table->string('status')->default('generated');
            $table->timestamps();
        });

        Schema::create('app_31_briefs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pack_id')->references('id')->on('app_31_brief_packs');
            $table->unsignedInteger('variation_number');
            $table->string('hook');
            $table->string('body');
            $table->string('cta')->nullable();
            $table->string('format')->nullable();
            $table->string('preview_label')->nullable();
            $table->timestamps();
        });

        Schema::create('app_31_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pack_id')->references('id')->on('app_31_brief_packs');
            $table->foreignId('user_id')->references('id')->on('app_31_users');
            $table->string('format');
            $table->string('file_name');
            $table->timestamps();
        });

        Schema::create('app_31_rules', function (Blueprint $table) {
            $table->id();
            $table->string('rule_type');
            $table->string('key');
            $table->string('value');
            $table->timestamps();
        });

        Schema::create('app_31_variation_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('variation_number');
            $table->string('hook_rule');
            $table->string('body_rule');
            $table->string('cta_rule');
            $table->string('preview_label');
            $table->timestamps();
        });

        Schema::create('app_31_keyword_maps', function (Blueprint $table) {
            $table->id();
            $table->string('hook_type');
            $table->string('phrase');
            $table->timestamps();
        });

        Schema::create('app_31_body_maps', function (Blueprint $table) {
            $table->id();
            $table->string('body_type');
            $table->string('phrase');
            $table->timestamps();
        });

        Schema::create('app_31_cta_maps', function (Blueprint $table) {
            $table->id();
            $table->string('cta_type');
            $table->string('phrase');
            $table->timestamps();
        });

        Schema::create('app_31_plan_limits', function (Blueprint $table) {
            $table->id();
            $table->string('plan')->unique();
            $table->unsignedInteger('max_variations');
            $table->unsignedInteger('max_ad_accounts');
            $table->unsignedInteger('max_weekly_packs');
            $table->timestamps();
        });

        Schema::create('app_31_pilot_signups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->references('id')->on('app_31_users');
            $table->string('brand_name');
            $table->decimal('price', 10, 2)->default(0);
            $table->string('status')->default('pilot');
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('app_31_case_studies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pack_id')->references('id')->on('app_31_brief_packs');
            $table->string('brand_name');
            $table->string('render_path');
            $table->string('pilot_status')->default('pilot');
            $table->timestamps();
        });

        Schema::create('app_31_render_paths', function (Blueprint $table) {
            $table->id();
            $table->string('path_name')->unique();
            $table->string('status')->default('not verified');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('app_31_render_paths');
        Schema::dropIfExists('app_31_case_studies');
        Schema::dropIfExists('app_31_pilot_signups');
        Schema::dropIfExists('app_31_plan_limits');
        Schema::dropIfExists('app_31_cta_maps');
        Schema::dropIfExists('app_31_body_maps');
        Schema::dropIfExists('app_31_keyword_maps');
        Schema::dropIfExists('app_31_variation_rules');
        Schema::dropIfExists('app_31_rules');
        Schema::dropIfExists('app_31_exports');
        Schema::dropIfExists('app_31_briefs');
        Schema::dropIfExists('app_31_brief_packs');
        Schema::dropIfExists('app_31_ad_creatives');
        Schema::dropIfExists('app_31_ad_accounts');
        Schema::dropIfExists('app_31_products');
    }
};
