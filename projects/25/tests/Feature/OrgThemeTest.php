<?php

namespace Tests\Feature;

use App\Models\Org;
use App\Models\ThemeSetting;
use App\Support\OrgTheme;
use Tests\Support\OrgFixture;
use Tests\TestCase;

class OrgThemeTest extends TestCase
{
    public function test_org_settings_are_open_only_to_an_org_admin(): void
    {
        $org = Org::first();
        $staff = OrgFixture::staff($org);

        $response = $this->actingAs($staff)->get(route('settings'));

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error');
        $this->assertStringContainsString('org admin', session('error'));
    }

    public function test_an_admin_saves_org_contact_details_and_theme_values_to_the_database(): void
    {
        $org = Org::first();
        $admin = OrgFixture::admin($org);

        $response = $this->actingAs($admin)->put(route('settings.update'), [
            'org_name' => 'Cincinnati Housing Coalition',
            'contact_email' => 'pilot@cincinnatihousingcoalition.example',
            'app_name' => 'CHC Home Base',
            'logo_direction' => 'A house outline with a vertical anchor line',
            'primary_color' => '#7A3B2A',
            'accent_color' => '#D9C27A',
            'background_color' => '#EFE9DC',
            'text_color' => '#22303A',
            'display_font' => 'Fraunces',
            'ui_font' => 'Inter',
            'voice_tone' => 'plain, practical, non-judgmental',
        ]);

        $response->assertRedirect(route('settings'));
        $response->assertSessionHas('status');

        $theme = ThemeSetting::where('org_id', $org->id)->first();

        $this->assertSame('CHC Home Base', $theme->app_name);
        $this->assertSame('#7A3B2A', $theme->palette_json['primary']);
        $this->assertSame('#EFE9DC', $theme->palette_json['background']);
        $this->assertSame('Fraunces', $theme->typography_json['display']);
        $this->assertSame('A house outline with a vertical anchor line', $theme->logo_direction);
    }

    public function test_a_paid_orgs_pages_render_the_org_theme_and_a_pilot_org_keeps_the_brand_defaults(): void
    {
        $org = Org::first();
        $admin = OrgFixture::admin($org);

        $this->actingAs($admin)->put(route('settings.update'), [
            'org_name' => 'Cincinnati Housing Coalition',
            'contact_email' => 'pilot@cincinnatihousingcoalition.example',
            'app_name' => 'CHC Home Base',
            'primary_color' => '#7A3B2A',
        ]);

        $pilotTheme = OrgTheme::for($admin->fresh());

        $this->assertFalse($pilotTheme['branded']);
        $this->assertSame('#B35A34', $pilotTheme['colors']['primary']);

        $org->update(['license_status' => 'paid']);

        $paidTheme = OrgTheme::for($admin->fresh());

        $this->assertTrue($paidTheme['branded']);
        $this->assertSame('CHC Home Base', $paidTheme['name']);
        $this->assertSame('#7A3B2A', $paidTheme['colors']['primary']);

        $page = $this->actingAs($admin->fresh())->get(route('dashboard'));

        $page->assertOk();
        $page->assertSee('CHC Home Base');
        $page->assertSee('--primary: #7A3B2A');
    }

    public function test_an_invalid_color_is_rejected_instead_of_silently_saved(): void
    {
        $org = Org::first();
        $admin = OrgFixture::admin($org);

        $response = $this->actingAs($admin)->put(route('settings.update'), [
            'org_name' => 'Cincinnati Housing Coalition',
            'contact_email' => 'pilot@cincinnatihousingcoalition.example',
            'primary_color' => 'not-a-color',
        ]);

        $response->assertSessionHasErrors('primary_color');
        $this->assertNotSame('#not-a-color', ThemeSetting::where('org_id', $org->id)->first()->palette_json['primary']);
    }

    public function test_an_admin_sets_staff_and_client_access_and_cannot_demote_themself(): void
    {
        $org = Org::first();
        $admin = OrgFixture::admin($org);
        $member = OrgFixture::staff($org);

        $this->actingAs($admin)->post(route('settings.access'), [
            'user_id' => $member->id,
            'role' => 'client',
        ])->assertSessionHas('status');

        $this->assertSame('client', $member->fresh()->role);

        $response = $this->actingAs($admin)->post(route('settings.access'), [
            'user_id' => $admin->id,
            'role' => 'staff',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('cannot remove your own admin', session('error'));
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_an_admin_cannot_grant_access_to_a_user_from_another_org(): void
    {
        $org = Org::first();
        $admin = OrgFixture::admin($org);
        $outsider = OrgFixture::user(OrgFixture::org('Other Org'), 'client');

        $response = $this->actingAs($admin)->post(route('settings.access'), [
            'user_id' => $outsider->id,
            'role' => 'admin',
        ]);

        $response->assertSessionHas('error');
        $this->assertSame('client', $outsider->fresh()->role);
    }
}
