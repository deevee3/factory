<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Plan;
use App\Models\PlanStep;
use App\Models\Swap;
use App\Models\User;
use Tests\TestCase;

class SwapPlanTest extends TestCase
{
    public function test_try_swap_records_the_swap_and_links_to_the_plan_page(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'maya']);
        $item = Item::where('name', 'Breakfast cereal')->first();

        $response = $this->actingAs($user)->post('/items/'.$item->id.'/swap', [
            'swap_text' => 'Oats or eggs',
            'start_date' => '2026-12-02',
        ]);

        $response->assertRedirect('/plans');
        $response->assertSessionHas('status');

        $swap = Swap::first();
        $this->assertNotNull($swap);
        $this->assertSame('Oats or eggs', $swap->swap_text);
        $this->assertSame('planned', $swap->status);
    }

    public function test_a_swap_becomes_a_weekly_plan_with_a_step_due_at_the_end_of_the_week(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'maya']);
        $item = Item::where('name', 'Breakfast cereal')->first();

        $this->actingAs($user)->post('/items/'.$item->id.'/swap', ['swap_text' => 'Oats or eggs']);

        $response = $this->actingAs($user)->post('/plans', [
            'swap_id' => Swap::first()->id,
            'week_start' => '2026-12-02',
            'reminder_day' => 'thursday',
        ]);

        $response->assertRedirect('/plans');
        $response->assertSessionHas('status');

        $plan = Plan::first();
        $this->assertNotNull($plan);
        $this->assertSame('thursday', $plan->reminder_day);

        $step = PlanStep::first();
        $this->assertNotNull($step);
        $this->assertSame('2026-12-08', $step->due_date->toDateString());
        $this->assertSame('todo', $step->status);
        $this->assertSame('active', Swap::first()->status);
    }

    public function test_marking_the_last_step_done_completes_the_swap(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'maya']);
        $item = Item::where('name', 'Soda')->first();

        $this->actingAs($user)->post('/items/'.$item->id.'/swap', ['swap_text' => 'Sparkling water']);
        $this->actingAs($user)->post('/plans', [
            'swap_id' => Swap::first()->id,
            'week_start' => '2026-12-02',
            'reminder_day' => 'monday',
        ]);

        $step = PlanStep::first();

        $response = $this->actingAs($user)->post('/plans/steps/'.$step->id.'/done');

        $response->assertRedirect('/plans');
        $this->assertSame('done', PlanStep::first()->status);
        $this->assertSame('completed', Swap::first()->status);
        $this->assertNotNull(Swap::first()->completed_at);
    }

    public function test_a_free_account_is_limited_to_one_swap_plan(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'maya']);
        $item = Item::where('name', 'Bread')->first();

        $this->actingAs($user)->post('/items/'.$item->id.'/swap', ['swap_text' => 'Sourdough']);
        $this->actingAs($user)->post('/plans', [
            'swap_id' => Swap::first()->id,
            'week_start' => '2026-12-02',
            'reminder_day' => 'monday',
        ]);

        $this->actingAs($user)->post('/plans', [
            'swap_id' => Swap::first()->id,
            'week_start' => '2026-12-09',
            'reminder_day' => 'monday',
        ])->assertRedirect('/billing')->assertSessionHas('error');

        $this->assertSame(1, Plan::count());
    }

    public function test_another_account_cannot_mark_someone_else_s_step_done(): void
    {
        $owner = User::factory()->create(['workos_user_id' => 'owner']);
        $intruder = User::factory()->create(['workos_user_id' => 'intruder']);
        $item = Item::where('name', 'Chips')->first();

        $this->actingAs($owner)->post('/items/'.$item->id.'/swap', ['swap_text' => 'Nuts']);
        $this->actingAs($owner)->post('/plans', [
            'swap_id' => Swap::first()->id,
            'week_start' => '2026-12-02',
            'reminder_day' => 'monday',
        ]);

        $step = PlanStep::first();

        $this->actingAs($intruder)->post('/plans/steps/'.$step->id.'/done')
            ->assertRedirect('/plans')
            ->assertSessionHas('error');

        $this->assertSame('todo', PlanStep::first()->status);
    }
}
