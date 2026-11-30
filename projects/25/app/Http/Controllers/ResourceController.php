<?php

namespace App\Http\Controllers;

use App\Models\OrgResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Org resources (PRD page "Org resources"): staff add, edit, and publish
 * resources and the referral path; clients of the same org see them on their
 * home page. The referral path is an Org License feature — a pilot org's
 * resources render without it.
 */
class ResourceController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $org = $user->org;

        if (! $org) {
            return redirect()->route('login')->with('error', 'Your account is not attached to an organization yet.');
        }

        $resources = OrgResource::where('org_id', $org->id)
            ->orderBy('published_at')
            ->orderBy('title')
            ->get();

        return view('resources.index', [
            'org' => $org,
            'resources' => $resources,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isStaff()) {
            return redirect()->route('dashboard')->with('error', 'Only org staff can add resources.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'url' => ['nullable', 'string', 'max:300'],
            'referral_path' => ['nullable', 'string', 'max:300'],
        ]);

        OrgResource::create([
            'org_id' => $user->org_id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'url' => $validated['url'] ?? null,
            'referral_path' => $validated['referral_path'] ?? null,
            'published_at' => now(),
        ]);

        return redirect()->route('resources.index')->with('status', 'Resource published.');
    }

    public function update(Request $request, OrgResource $resource): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isStaff() || $resource->org_id !== $user->org_id) {
            return redirect()->route('dashboard')->with('error', 'You can only edit resources in your own organization.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'url' => ['nullable', 'string', 'max:300'],
            'referral_path' => ['nullable', 'string', 'max:300'],
            'published' => ['boolean'],
        ]);

        $resource->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'url' => $validated['url'] ?? null,
            'referral_path' => $validated['referral_path'] ?? null,
            'published_at' => ($request->boolean('published')) ? now() : null,
        ]);

        return redirect()->route('resources.index')
            ->with('status', $request->boolean('published') ? 'Resource saved and published.' : 'Resource saved. It is unpublished until you publish it.');
    }
}
