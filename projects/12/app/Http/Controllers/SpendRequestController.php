<?php

namespace App\Http\Controllers;

use App\Services\SpendRequestService;
use Illuminate\Http\RedirectResponse;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SpendRequestController extends Controller
{
    public function create(): View
    {
        $team = Team::forUser(\Illuminate\Support\Facades\Auth::user());

        return view('requests/create', [
            'team' => $team,
            'cards' => $team->cards()->orderBy('card_id')->get(),
            'categories' => $team->merchantCategories()->where('enabled', true)->orderBy('name')->get(),
        ]);
    }

    /**
     * Validate, score, store, update the card budget, issue a receipt or raise
     * a fraud flag, and show the result.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'merchant' => ['required', 'string', 'max:255'],
            'merchant_category' => ['nullable', 'string', 'max:100'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'context' => ['nullable', 'string', 'max:2000'],
            'card_id' => ['required', 'string', 'max:64'],
        ]);

        $team = Team::forUser($request->user());

        $result = (new SpendRequestService())->submit(
            $team,
            $validated,
            $request->user()->display_name,
        );

        if (! $result['ok']) {
            $target = ($result['redirect'] ?? '') === 'billing'
                ? route('billing')
                : route('requests.create');

            return redirect()->to($target)
                ->with('error', $result['error'])
                ->with('form', $validated);
        }

        $requestModel = $result['request'];

        $message = match ($requestModel->decision) {
            'approve' => 'Approved: $'.$requestModel->approved_amount.' to '.$requestModel->merchant.' (score '.$requestModel->score.', receipt issued).',
            'limit' => 'Limited: $'.$requestModel->approved_amount.' of the requested $'.$requestModel->amount.' (score '.$requestModel->score.', receipt issued).',
            default => 'Denied: score '.$requestModel->score.'. Budget unchanged.',
        };

        if ($requestModel->flags()->exists()) {
            $message .= ' Fraud flag raised.';
        }

        return redirect()->route('dashboard')->with('status', $message);
    }
}
