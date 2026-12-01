<?php

namespace Tests\Feature;

use App\Models\Action;
use App\Models\Couple;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ActionTest extends TestCase
{
    use CoupleFixture;
    use RefreshDatabase;

    public function test_an_action_can_be_completed_and_reflected_on(): void
    {
        $couple = $this->signInCouple();

        $action = Action::create([
            'couple_id' => $couple->id,
            'action_type' => 'Conversation prompt',
            'action_text' => 'Ask: "What would make this week easier?"',
            'priority' => 1,
            'due_date' => Carbon::today(),
            'status' => 'pending',
        ]);

        $this->get('/actions/'.$action->id)
            ->assertOK()
            ->assertSee('Conversation prompt');

        $this->post('/actions/'.$action->id.'/complete')->assertRedirect('/actions/'.$action->id);

        $action->refresh();
        $this->assertSame('completed', $action->status);
        $this->assertNotNull($action->completed_at);

        $this->post('/actions/'.$action->id.'/reflection', [
            'reflection' => 'We talked for ten minutes before bedtime.',
        ])->assertRedirect('/actions/'.$action->id);

        $action->refresh();
        $this->assertSame('We talked for ten minutes before bedtime.', $action->reflection);
    }

    public function test_a_user_cannot_open_another_couple_s_action(): void
    {
        $otherCouple = Couple::create([
            'user_id' => $this->user(['email' => 'other@example.com'])->id,
            'partner_a_name' => 'Other A',
            'partner_b_name' => 'Other B',
            'timezone' => 'UTC',
        ]);

        $action = Action::create([
            'couple_id' => $otherCouple->id,
            'action_type' => 'Boundary',
            'action_text' => 'Protect 15 minutes before bedtime.',
            'priority' => 2,
        ]);

        $this->signInCouple();

        $this->get('/actions/'.$action->id)->assertNotFound();
        $this->post('/actions/'.$action->id.'/complete')->assertNotFound();
    }
}
