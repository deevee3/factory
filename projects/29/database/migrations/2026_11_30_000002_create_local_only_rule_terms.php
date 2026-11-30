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
     * The local-only rule lives in this table, not in page logic: the
     * directory and the submission flow both read these include/exclude
     * terms (the PRD's keyword map) to decide what may be shown.
     */
    public function up(): void
    {
        Schema::create('local_only_rule_terms', function (Blueprint $table) {
            $table->id();
            $table->string('term');
            $table->string('rule_type'); // 'include' or 'exclude'
            $table->timestamps();
            $table->unique(['term', 'rule_type']);
        });

        $include = [
            'cincinnati', 'reds', 'over-the-rhine', 'eden park', 'clifton',
            'norwood', 'covington', 'great american ball park', 'neighborhood',
            'local-only', 'cannot scale', 'place-bound',
        ];

        $exclude = [
            'nationwide', 'franchise', 'global', 'scalable', 'online-only',
            'delivery anywhere', 'generic coffee shop', 'generic trend',
        ];

        foreach ($include as $term) {
            DB::table('local_only_rule_terms')->insert([
                'term' => $term,
                'rule_type' => 'include',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($exclude as $term) {
            DB::table('local_only_rule_terms')->insert([
                'term' => $term,
                'rule_type' => 'exclude',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('local_only_rule_terms');
    }
};
