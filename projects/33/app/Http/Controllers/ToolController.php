<?php

namespace App\Http\Controllers;

use App\Models\RankRule;
use App\Models\Tool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ToolController extends Controller
{
    /**
     * The tool registry: add, edit, and delete the programmatic tools, with
     * the ranking rule the scores are computed from.
     */
    public function index(Request $request): View
    {
        $minTotal = $request->query('min_total');

        $tools = Tool::ranked()->filter(
            fn (Tool $tool): bool => $minTotal === null || $tool->total_score >= (int) $minTotal
        )->values();

        return view('tools/index', [
            'tools' => $tools,
            'formula' => RankRule::activeFormula(),
            'minTotal' => $minTotal,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateTool($request);

        Tool::create([
            'name' => $validated['name'],
            'intent_score' => $validated['intent_score'],
            'conversion_score' => $validated['conversion_score'],
            'ease_score' => $validated['ease_score'],
            'status' => 'live',
        ]);

        return redirect()->route('tools')
            ->with('status', 'Tool added to the registry.');
    }

    public function edit(int $tool): View
    {
        return view('tools/edit', [
            'tool' => Tool::findOrFail($tool),
            'formula' => RankRule::activeFormula(),
        ]);
    }

    public function update(Request $request, int $tool): RedirectResponse
    {
        $validated = $this->validateTool($request);

        $model = Tool::findOrFail($tool);

        $model->update([
            'name' => $validated['name'],
            'intent_score' => $validated['intent_score'],
            'conversion_score' => $validated['conversion_score'],
            'ease_score' => $validated['ease_score'],
            'status' => $validated['status'],
        ]);

        return redirect()->route('tools')
            ->with('status', 'Tool updated. Total score: '.$model->total_score.'.');
    }

    public function destroy(int $tool): RedirectResponse
    {
        Tool::findOrFail($tool)->delete();

        return redirect()->route('tools')
            ->with('status', 'Tool removed from the registry.');
    }

    private function validateTool(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'intent_score' => ['required', 'integer', 'min:0', 'max:3'],
            'conversion_score' => ['required', 'integer', 'min:0', 'max:3'],
            'ease_score' => ['required', 'integer', 'min:0', 'max:3'],
            'status' => ['nullable', 'string', 'in:live,draft'],
        ]);
    }
}
