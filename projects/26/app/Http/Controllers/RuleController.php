<?php

namespace App\Http\Controllers;

use App\Models\Rule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RuleController extends Controller
{
    /**
     * The rules page: anyone can read them, signed-in users can manage
     * them. The editor uses the same rows live.
     */
    public function index(): View
    {
        return view('rules', [
            'banned' => Rule::where('type', 'banned')->orderBy('word')->get(),
            'allowed' => Rule::where('type', 'allowed')->orderBy('word')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'word' => ['required', 'string', 'max:64'],
            'type' => ['required', 'string', 'in:banned,allowed'],
        ]);

        Rule::create([
            'word' => strtolower(trim($validated['word'])),
            'type' => $validated['type'],
        ]);

        return redirect()->route('rules')
            ->with('status', ucfirst($validated['type']).' word added: '.$validated['word']);
    }

    public function destroy(int $id): RedirectResponse
    {
        $rule = Rule::findOrFail($id);
        $rule->delete();

        return redirect()->route('rules')->with('status', 'Rule deleted.');
    }
}
