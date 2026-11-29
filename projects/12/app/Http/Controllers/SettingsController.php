<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Card;
use Illuminate\Http\RedirectResponse;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Team, cards, limits, and the account (WorkOS identity is read-only).
     */
    public function show(Request $request): View
    {
        $team = Team::forUser($request->user());

        return view('settings', [
            'team' => $team,
            'cards' => $team->cards()->orderBy('card_id')->get(),
            'user' => $request->user(),
        ]);
    }

    public function renameTeam(Request $request): RedirectResponse
    {
        $team = Team::forUser($request->user());

        $validated = $request->validate(['name' => ['required', 'string', 'max:120']]);

        $team->update(['name' => $validated['name']]);

        AuditEvent::create([
            'team_id' => $team->id,
            'actor' => $request->user()->display_name,
            'action' => 'team_renamed: '.$validated['name'],
        ]);

        return redirect()->route('settings')->with('status', 'Team renamed.');
    }

    public function createCard(Request $request): RedirectResponse
    {
        $team = Team::forUser($request->user());

        $validated = $request->validate([
            'card_id' => ['required', 'string', 'max:64'],
            'name' => ['nullable', 'string', 'max:120'],
            'monthly_budget' => ['required', 'numeric', 'min:0'],
            'daily_limit' => ['required', 'numeric', 'min:0'],
            'max_amount' => ['required', 'numeric', 'min:0'],
        ]);

        if ($team->cards()->where('card_id', $validated['card_id'])->exists()) {
            return redirect()->route('settings')->with('error', 'Card '.$validated['card_id'].' already exists for this team.');
        }

        $card = Card::create([
            'team_id' => $team->id,
            'card_id' => $validated['card_id'],
            'name' => $validated['name'] ?? 'Agent card',
            'monthly_budget' => $validated['monthly_budget'],
            'remaining_budget' => $validated['monthly_budget'],
            'daily_limit' => $validated['daily_limit'],
            'max_amount' => $validated['max_amount'],
            'status' => 'active',
        ]);

        AuditEvent::create([
            'team_id' => $team->id,
            'actor' => $request->user()->display_name,
            'action' => 'card_created: '.$card->card_id.' with budget $'.$card->monthly_budget,
        ]);

        return redirect()->route('settings')->with('status', 'Card '.$card->card_id.' created.');
    }

    /**
     * One place for the three card limits: budget, daily limit, max amount.
     * Each is the number the scoring rules read.
     */
    public function updateCard(Request $request, Card $card): RedirectResponse
    {
        $team = Team::forUser($request->user());

        if ($card->team_id !== $team->id) {
            abort(403, 'That card belongs to another team.');
        }

        $validated = $request->validate([
            'remaining_budget' => ['nullable', 'numeric', 'min:0'],
            'monthly_budget' => ['nullable', 'numeric', 'min:0'],
            'daily_limit' => ['nullable', 'numeric', 'min:0'],
            'max_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'string', 'in:active,suspended'],
        ]);

        $card->update($validated);

        AuditEvent::create([
            'team_id' => $team->id,
            'actor' => $request->user()->display_name,
            'action' => 'card_updated: '.$card->card_id.' — '.$this->describe($validated),
        ]);

        return redirect()->route('settings')->with('status', 'Card '.$card->card_id.' updated.');
    }

    private function describe(array $values): string
    {
        return implode(', ', array_map(fn (string $key, $value) => $key.' = '.$value, array_keys($values), $values));
    }
}
