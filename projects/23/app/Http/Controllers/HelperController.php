<?php

namespace App\Http\Controllers;

use App\Models\Helper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HelperController extends Controller
{
    public function index(Request $request): View
    {
        $workspace = $request->user()->ensureWorkspace();

        return view('helpers.index', [
            'workspace' => $workspace,
            'helpers' => $workspace->helpers()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $workspace = $request->user()->ensureWorkspace();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $validated['workspace_id'] = $workspace->id;

        Helper::create($validated);

        return redirect()->route('helpers')->with('status', 'Helper added.');
    }

    public function destroy(Request $request, Helper $helper): RedirectResponse
    {
        $workspace = $request->user()->ensureWorkspace();

        if ($helper->workspace_id !== $workspace->id) {
            abort(404);
        }

        $helper->delete();

        return redirect()->route('helpers')->with('status', 'Helper removed. Their tasks are unassigned.');
    }
}
