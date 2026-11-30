<?php

namespace Tests\Feature;

use App\Models\AppSubscription;
use App\Models\CopyReviewFlag;
use App\Models\Page;
use App\Models\Rule;
use App\Models\User;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RuleAndCopyReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_rules_page_ships_with_the_prd_seed_words(): void
    {
        $this->assertSame(14, Rule::where('type', 'banned')->count());
        $this->assertSame(9, Rule::where('type', 'allowed')->count());
    }

    public function test_add_rule_rejects_an_empty_word_and_accepts_a_real_one(): void
    {
        $user = User::create(['name' => 'Maya', 'email' => 'maya@example.com']);

        $this->actingAs($user)->post('/rules', ['word' => '', 'type' => 'banned'])
            ->assertSessionHasErrors('word');

        $this->actingAs($user)->post('/rules', ['word' => 'delve', 'type' => 'banned'])
            ->assertRedirect(route('rules'));

        $this->assertSame('delve', Rule::where('word', 'delve')->first()->word);
    }

    public function test_guests_cannot_add_rules(): void
    {
        $this->post('/rules', ['word' => 'synergy', 'type' => 'banned'])->assertRedirect('/login');
    }

    public function test_copy_review_flags_banned_words_and_replace_fixes_them(): void
    {
        $user = User::create(['name' => 'Maya', 'email' => 'maya@example.com']);
        AppSubscription::create(['user_id' => $user->id, 'plan_id' => 2, 'status' => 'active']);

        $page = Page::create([
            'user_id' => $user->id,
            'title' => 'A revolutionary platform for your growth',
            'offer' => 'Simple service.',
            'status' => 'draft',
        ]);

        $this->actingAs($user)->post(route('pages.copy-review', $page))->assertRedirect(route('pages.edit', $page));

        $flags = CopyReviewFlag::where('page_id', $page->id)->get();
        $this->assertTrue($flags->count() >= 3);
        foreach ($flags as $flag) {
            $this->assertSame('title', $flag->field_name);
            $this->assertSame('plain', $flag->suggested_word);
        }

        $this->actingAs($user)->post(route('pages.replace', $page), [
            'field' => 'title',
            'word' => 'revolutionary',
        ])->assertRedirect();

        $this->assertStringContainsString('plain', $page->refresh()->title);
        $this->assertStringNotContainsString('revolutionary', $page->title);

        // The preview page shows the flags and the publish/export actions too.
        $this->actingAs($user)->get(route('pages.preview', $page))
            ->assertOk()
            ->assertSee('Copy review')
            ->assertSee('Publish');
    }

    public function test_rule_changes_are_used_by_the_editor_live(): void
    {
        $user = User::create(['name' => 'Maya', 'email' => 'maya@example.com']);
        AppSubscription::create(['user_id' => $user->id, 'plan_id' => 2, 'status' => 'active']);

        Rule::create(['word' => 'synergy', 'type' => 'banned']);

        $page = Page::create(['user_id' => $user->id, 'title' => 'Synergy services', 'status' => 'draft']);

        $this->actingAs($user)->post(route('pages.copy-review', $page));
        $this->assertSame('synergy', CopyReviewFlag::where('page_id', $page->id)->first()->banned_word);

        $rule = Rule::where('word', 'synergy')->first();
        $this->actingAs($user)->delete(route('rules.delete', $rule->id));

        $this->actingAs($user)->post(route('pages.copy-review', $page));
        $this->assertSame(0, CopyReviewFlag::where('page_id', $page->id)->count());
    }
}
