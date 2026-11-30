<?php

namespace App\Http\Controllers;

use App\Models\ThemeSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Settings (PRD page "Settings/account"): the org admin edits the org name,
 * contact email, branding theme values, and who has staff or client access.
 * Theme values saved here are what a paid org's pages render with.
 */
class SettingsController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isAdmin()) {
            return redirect()->route('dashboard')->with('error', 'Only an org admin can open org settings.');
        }

        return view('settings', [
            'org' => $user->org,
            'theme' => $user->org?->themeSettings,
            'members' => User::where('org_id', $user->org_id)->orderBy('role')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isAdmin()) {
            return redirect()->route('dashboard')->with('error', 'Only an org admin can change org settings.');
        }

        $org = $user->org;

        $validated = $request->validate([
            'org_name' => ['required', 'string', 'max:120'],
            'contact_email' => ['required', 'email'],
            'app_name' => ['nullable', 'string', 'max:60'],
            'logo_direction' => ['nullable', 'string', 'max:300'],
            'primary_color' => ['nullable', 'regex:/^#[0-9A-Za-z]{6}$/'],
            'accent_color' => ['nullable', 'regex:/^#[0-9A-Za-z]{6}$/'],
            'background_color' => ['nullable', 'regex:/^#[0-9A-Za-z]{6}$/'],
            'text_color' => ['nullable', 'regex:/^#[0-9A-Za-z]{6}$/'],
            'display_font' => ['nullable', 'string', 'max:40'],
            'ui_font' => ['nullable', 'string', 'max:40'],
            'voice_tone' => ['nullable', 'string', 'max:120'],
        ]);

        $org->update([
            'name' => $validated['org_name'],
            'contact_email' => $validated['contact_email'],
        ]);

        $theme = $org->themeSettings ?? ThemeSetting::create(['org_id' => $org->id]);

        $theme->update([
            'app_name' => $validated['app_name'] ?? $theme->app_name,
            'logo_direction' => $validated['logo_direction'] ?? $theme->logo_direction,
            'palette_json' => array_merge($theme->palette_json ?? [], array_filter([
                'primary' => $validated['primary_color'] ?? null,
                'accent' => $validated['accent_color'] ?? null,
                'background' => $validated['background_color'] ?? null,
                'text' => $validated['text_color'] ?? null,
            ])),
            'typography_json' => array_merge($theme->typography_json ?? [], array_filter([
                'display' => $validated['display_font'] ?? null,
                'ui' => $validated['ui_font'] ?? null,
            ])),
            'voice_tone' => $validated['voice_tone'] ?? $theme->voice_tone,
        ]);

        $org->update(['branding_theme_json' => $theme->palette_json]);

        return redirect()->route('settings')->with('status', 'Org settings saved. The theme is applied to org pages once the Org License is paid.');
    }

    /**
     * Staff/client access: an org admin sets a member's role. Members of other
     * orgs are never touched.
     */
    public function updateAccess(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isAdmin()) {
            return redirect()->route('dashboard')->with('error', 'Only an org admin can change access.');
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer'],
            'role' => ['required', 'in:admin,staff,client'],
        ]);

        $member = User::where('id', $validated['user_id'])
            ->where('org_id', $user->org_id)
            ->first();

        if (! $member) {
            return redirect()->route('settings')->with('error', 'That account is not in your organization.');
        }

        if ($member->id === $user->id && $validated['role'] !== 'admin') {
            return redirect()->route('settings')->with('error', 'You cannot remove your own admin access.');
        }

        $member->update(['role' => $validated['role']]);

        return redirect()->route('settings')->with('status', $member->name.' is now '.$validated['role'].'.');
    }
}
