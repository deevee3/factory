<?php

namespace Tests\Feature;

use App\Models\Action;
use App\Models\Conflict;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConflictTest extends TestCase
{
    use CoupleFixture;
    use RefreshDatabase;

    public function test_a_conflict_is_stored_and_scored_against_the_keyword_map(): void
    {
        $this->seed(DatabaseSeeder::class);
        $couple = $this->signInCouple();

        $response = $this->post('/conflict', [
            'issue_text' => 'You never help with the kids and I feel ignored.',
            'partner_a_need' => 'help with bedtime',
            'partner_b_need' => 'more time together',
            'next_step' => 'Split the bedtime routine tonight.',
        ]);

        // The filled template is shown straight after the entry is saved.
        $response->assertOK()
            ->assertSee('Conflict template')
            ->assertSee('Split the bedtime routine tonight.')
            ->assertSee('High conflict risk')
            ->assertSee('Connection risk');

        $conflict = Conflict::firstWhere('couple_id', $couple->id);

        $this->assertNotNull($conflict);
        $this->assertSame('Split the bedtime routine tonight.', $conflict->next_step);

        $this->get('/conflict')
            ->assertOK()
            ->assertSee('You never help with the kids and I feel ignored.')
            ->assertSee('Watched keywords:');

        // The keyword rule turns a scored conflict into a suggested action.
        $this->assertSame(
            1,
            Action::where('couple_id', $couple->id)->where('action_type', 'Conflict template')->count()
        );
    }

    public function test_a_conflict_without_the_issue_text_is_not_stored(): void
    {
        $this->signInCouple();

        $this->post('/conflict', ['issue_text' => ''])->assertSessionHasErrors('issue_text');

        $this->assertSame(0, Conflict::count());
    }
}
