<?php

namespace App\Http\Controllers;

use App\Models\AppSubscription;
use App\Models\FeelingLog;
use App\Models\Plan;
use App\Models\Swap;
use App\Models\UserItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account settings: profile, the plan the account is on, and the data
     * the user can export or delete. Email is managed by WorkOS and shown
     * read-only.
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('settings', [
            'user' => $user,
            'subscriptions' => AppSubscription::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get(),
            'counts' => [
                'saved' => UserItem::where('user_id', $user->id)->count(),
                'swaps' => Swap::where('user_id', $user->id)->count(),
                'plans' => Plan::where('user_id', $user->id)->count(),
                'logs' => FeelingLog::where('user_id', $user->id)->count(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'display_name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update($validated);

        return redirect()->route('settings')
            ->with('status', 'Account updated.');
    }

    /**
     * Export personal data as CSV. Pilot plan only.
     */
    public function export(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isPaid()) {
            return redirect()->route('billing')
                ->with('error', 'Export is part of the Pilot plan. Upgrade to download your data.');
        }

        $lines = ['type,name,flags,score,swap,date'];

        foreach (UserItem::where('user_id', $user->id)->get() as $saved) {
            $lines[] = implode(',', [
                'saved_item',
                '"'.$saved->item->name.'"',
                '"'.implode('|', $saved->item->flags()).'"',
                $saved->item->score,
                '',
                $saved->saved_at->toAtomString(),
            ]);
        }

        foreach (Swap::where('user_id', $user->id)->get() as $swap) {
            $lines[] = implode(',', [
                'swap',
                '"'.$swap->item->name.'"',
                '',
                $swap->item->score,
                '"'.$swap->swap_text.'"',
                $swap->created_at->toAtomString(),
            ]);
        }

        foreach (FeelingLog::where('user_id', $user->id)->get() as $log) {
            $lines[] = implode(',', [
                'feeling_log',
                '"'.$log->swap?->swap_text.'"',
                '',
                '',
                '"energy:'.$log->energy.' digestion:'.$log->digestion.' skin:'.$log->skin.' mood:'.$log->mood.'"',
                $log->logged_at->toAtomString(),
            ]);
        }

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="clear-plate-data.csv"',
        ]);
    }

    /**
     * Delete personal data. The WorkOS identity stays (sign-in still works);
     * everything the app stored about the user is removed.
     */
    public function deleteData(Request $request): RedirectResponse
    {
        $user = $request->user();

        UserItem::where('user_id', $user->id)->delete();
        FeelingLog::where('user_id', $user->id)->delete();
        Plan::where('user_id', $user->id)->delete();
        Swap::where('user_id', $user->id)->delete();
        AppSubscription::where('user_id', $user->id)->delete();

        $user->update(['plan_status' => 'free']);

        return redirect()->route('settings')
            ->with('status', 'Your saved items, swaps, plans, logs, and subscription records were deleted.');
    }
}
