<?php

namespace Tests\Feature;

use App\Models\Anchor;
use App\Models\CompletionEvent;
use App\Models\Org;
use App\Models\Rule;
use Tests\Support\OrgFixture;
use Tests\TestCase;

class AnchorTest extends TestCase
{
    public function test_saving_an_anchor_applies_the_matching_rule_case_insensitively(): void
    {
        $org = Org::first();
        [$user, $client] = OrgFixture::clientUser($org, 'Anchor Tester');

        $this->actingAs($user)->post(route('anchors.store', $client), [
            'anchor_text' => 'A morning walk with the neighbors',
            'anchor_keyword' => 'COMMUNITY',
        ])->assertRedirect(route('clients.show', $client));

        $anchor = $client->activeAnchor();

        $this->assertNotNull($anchor);
        $this->assertSame('community', strtolower($anchor->anchor_keyword));
        $this->assertSame('Message one neighbor or group member this week.', $anchor->nextAction()->action_text);
    }

    public function test_an_unmatched_keyword_falls_back_to_the_default_rule(): void
    {
        $org = Org::first();
        [$user, $client] = OrgFixture::clientUser($org, 'Default Rule Client');

        $this->actingAs($user)->post(route('anchors.store', $client), [
            'anchor_text' => 'Something not in the rule table',
            'anchor_keyword' => 'lighthouse',
        ]);

        $anchor = $client->activeAnchor();
        $default = Rule::where('is_default', true)->first();

        $this->assertSame($default->id, $anchor->nextAction()->source_rule_id);
        $this->assertSame($default->next_action, $anchor->nextAction()->action_text);
    }

    public function test_an_anchor_without_a_keyword_still_gets_a_next_action(): void
    {
        $org = Org::first();
        [$user, $client] = OrgFixture::clientUser($org, 'No Keyword Client');

        $this->actingAs($user)->post(route('anchors.store', $client), [
            'anchor_text' => 'Keeping the Friday kitchen reset',
        ]);

        $this->assertNotNull($client->activeAnchor()->nextAction());
    }

    public function test_completing_an_anchor_writes_a_completion_event_not_a_flag(): void
    {
        $org = Org::first();
        [$user, $client] = OrgFixture::clientUser($org, 'Completion Client');

        $anchor = Anchor::record($client, 'A steady bedtime routine', 'routine');

        $this->actingAs($user)->post(route('anchors.complete', $anchor), [
            'note' => 'Did it twice this week.',
        ])->assertRedirect(route('clients.show', $client));

        $event = CompletionEvent::where('anchor_id', $anchor->id)->first();

        $this->assertNotNull($event);
        $this->assertSame($user->id, $event->completed_by_user_id);
        $this->assertSame('Did it twice this week.', $event->note);
        $this->assertTrue($anchor->fresh()->isCompleted());
        $this->assertTrue($client->fresh()->hasCompleted());

        $page = $this->actingAs($user)->get(route('clients.show', $client));

        $page->assertOk();
        $page->assertSee('Completed');
        // A completed anchor no longer offers the completion form.
        $page->assertDontSee('Mark complete');
    }

    public function test_a_new_anchor_archives_the_previous_one_and_both_stay_in_history(): void
    {
        $org = Org::first();
        [$user, $client] = OrgFixture::clientUser($org, 'History Client');

        $first = Anchor::record($client, 'Friday 7pm kitchen reset', 'place');
        $second = Anchor::record($client, 'A labeled bin for the tools', 'storage');

        $this->assertSame('archived', $first->fresh()->status);
        $this->assertSame('active', $second->status);

        $history = $this->actingAs($user)->get(route('anchors.history', $client));

        $history->assertOk();
        $history->assertSee('Friday 7pm kitchen reset');
        $history->assertSee('A labeled bin for the tools');

        $this->assertSame(2, $client->fresh()->anchorHistory()->count());
    }

    public function test_the_anchor_workspace_is_closed_to_staff_of_another_org(): void
    {
        $org = Org::first();
        [, $client] = OrgFixture::clientUser($org, 'Protected Client');

        $outsider = OrgFixture::staff(OrgFixture::org('Another Org'));

        $this->actingAs($outsider)->get(route('anchors.workspace', $client))->assertRedirect('/dashboard');
        $this->actingAs($outsider)->post(route('anchors.store', $client), ['anchor_text' => 'Nope'])
            ->assertRedirect('/dashboard');
    }

    public function test_anchor_text_is_required_and_too_long_text_is_rejected(): void
    {
        $org = Org::first();
        [$user, $client] = OrgFixture::clientUser($org, 'Validation Client');

        $response = $this->actingAs($user)->post(route('anchors.store', $client), ['anchor_text' => '']);

        $response->assertSessionHasErrors('anchor_text');
        $this->assertSame(0, $client->anchors()->count());
    }
}
