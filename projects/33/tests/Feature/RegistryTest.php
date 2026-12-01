<?php

namespace Tests\Feature;

use App\Models\Tool;
use App\Models\User;
use Tests\TestCase;

class RegistryTest extends TestCase
{
    public function test_a_signed_in_user_sees_the_registry_with_the_ranking_rule(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_registry']);

        $response = $this->actingAs($user)->get('/tools');

        $response->assertOk();
        $response->assertSee('total_score = intent_score + conversion_score + ease_score');
        $response->assertSee('Freelancer Hourly Rate Calculator');
    }

    public function test_adding_a_tool_stores_it_and_computes_the_total_score(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_registry']);

        $response = $this->actingAs($user)->post('/tools', [
            'name' => 'Late invoice fee calculator',
            'intent_score' => 3,
            'conversion_score' => 2,
            'ease_score' => 1,
        ]);

        $response->assertRedirect('/tools');
        $response->assertSessionHas('status');

        $tool = Tool::where('name', 'Late invoice fee calculator')->first();

        $this->assertNotNull($tool);
        $this->assertSame(6, (int) $tool->total_score);
        $this->assertSame('late-invoice-fee-calculator', $tool->slug);
    }

    public function test_a_bad_score_is_rejected(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_registry']);

        $response = $this->actingAs($user)->post('/tools', [
            'name' => '',
            'intent_score' => 9,
            'conversion_score' => 1,
            'ease_score' => 1,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('errors');
    }

    public function test_editing_a_tool_recomputes_its_total_and_ranks_it_again(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_registry']);

        $tool = Tool::create([
            'name' => 'Scope creep tracker',
            'intent_score' => 1,
            'conversion_score' => 1,
            'ease_score' => 1,
        ]);

        $response = $this->actingAs($user)->put('/tools/'.$tool->id, [
            'name' => 'Scope creep tracker',
            'intent_score' => 3,
            'conversion_score' => 3,
            'ease_score' => 3,
            'status' => 'live',
        ]);

        $response->assertRedirect('/tools');

        $fresh = $tool->fresh();
        $this->assertSame(9, (int) $fresh->total_score);
        $this->assertSame('live', $fresh->status);

        // Recomputed total puts it at the top of the ranked registry (the
        // seeded calculator also scores 9, so ties are broken by id).
        $topTwo = array_slice(Tool::ranked()->pluck('name')->all(), 0, 2);
        $this->assertContains('Scope creep tracker', $topTwo);
    }

    public function test_deleting_a_tool_removes_it_from_the_registry(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_registry']);

        $tool = Tool::create([
            'name' => 'Throwaway tool',
            'intent_score' => 1,
            'conversion_score' => 1,
            'ease_score' => 1,
        ]);

        $response = $this->actingAs($user)->delete('/tools/'.$tool->id);

        $response->assertRedirect('/tools');
        $this->assertNull(Tool::find($tool->id));
    }

    public function test_the_registry_can_be_filtered_by_total_score(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_registry']);

        $response = $this->actingAs($user)->get('/tools?min_total=7');

        $response->assertOk();

        // Seeded totals are 9, 7, 6 and 5, so the 5-score tool drops out.
        $this->assertStringNotContainsString('Freelancer shipping cost calculator', $response->getContent());
        $this->assertStringContainsString('Freelancer Hourly Rate Calculator', $response->getContent());
    }
}
