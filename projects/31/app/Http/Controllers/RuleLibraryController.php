<?php

namespace App\Http\Controllers;

use App\Models\BodyMap;
use App\Models\CtaMap;
use App\Models\KeywordMap;
use App\Models\Rule;
use App\Models\VariationRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Rule library (PRD page "Rule library").
 *
 * Every rule the generator uses is stored here, so edits change future packs.
 */
class RuleLibraryController extends Controller
{
    public function index(): View
    {
        return view('rules', [
            'rules' => Rule::orderBy('rule_type')->orderBy('key')->get(),
            'variationRules' => VariationRule::orderBy('variation_number')->get(),
            'keywordMaps' => KeywordMap::orderBy('hook_type')->orderBy('id')->get(),
            'bodyMaps' => BodyMap::orderBy('body_type')->orderBy('id')->get(),
            'ctaMaps' => CtaMap::orderBy('cta_type')->orderBy('id')->get(),
        ]);
    }

    public function updateRule(Request $request, Rule $rule): RedirectResponse
    {
        $validated = $request->validate([
            'rule_type' => ['required', 'string', 'max:100'],
            'key' => ['required', 'string', 'max:100'],
            'value' => ['required', 'string', 'max:500'],
        ]);

        $rule->update($validated);

        return redirect()->route('rules')->with('status', 'Rule saved. Future packs use it.');
    }

    public function updateMap(Request $request, string $table, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'max:100'],
            'phrase' => ['required', 'string', 'max:255'],
        ]);

        $model = match ($table) {
            'keyword' => KeywordMap::find($id),
            'body' => BodyMap::find($id),
            'cta' => CtaMap::find($id),
            default => null,
        };

        if ($model === null) {
            return redirect()->route('rules')->with('error', 'That map entry no longer exists.');
        }

        $column = $table === 'keyword' ? 'hook_type' : ($table === 'body' ? 'body_type' : 'cta_type');

        $model->update([$column => $validated['type'], 'phrase' => $validated['phrase']]);

        return redirect()->route('rules')->with('status', 'Map phrase saved. Future packs use it.');
    }
}
