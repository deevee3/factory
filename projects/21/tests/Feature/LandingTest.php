<?php

namespace Tests\Feature;

use App\Models\Artifact;
use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_landing_page_is_public_and_shows_the_seed_artifact(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Handmark');
        $response->assertSee('Proof it was made by a person.');
        $response->assertSee('Glenride camel mark');
        $response->assertSee('Human-made premium');
        $response->assertSee('Visible imperfection');
    }

    public function test_health_endpoint_answers(): void
    {
        $this->get('/up')->assertStatus(200);
    }

    public function test_the_prd_tables_are_created_with_the_app_namespace(): void
    {
        foreach ([
            'human_artifacts_users',
            'human_artifacts_creators',
            'human_artifacts_artifacts',
            'human_artifacts_signals',
            'human_artifacts_rules',
            'human_artifacts_scores',
            'human_artifacts_orders',
            'human_artifacts_subscriptions',
            'human_artifacts_certificates',
        ] as $table) {
            $this->assertTrue(
                \Illuminate\Support\Facades\Schema::hasTable($table),
                'missing table '.$table
            );
        }
    }

    public function test_seed_data_is_present_after_migrate(): void
    {
        $this->assertSame(5, \App\Models\Rule::count(), 'five scoring rules ship with the app');

        $artifact = Artifact::where('title', 'Glenride camel mark')->first();

        $this->assertNotNull($artifact);
        $this->assertSame(6, $artifact->score()->score);
        $this->assertSame('Human-made premium', $artifact->score()->badge);
    }
}
