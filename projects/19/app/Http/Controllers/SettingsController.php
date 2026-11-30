<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Account settings: the app profile fields stored in the shared database
     * plus this account's Stripe payment records. Email is managed by WorkOS
     * and shown read-only.
     */
    public function show(): View
    {
        $user = Auth::user();
        $profile = $user->ensureProfile();

        return view('settings', [
            'user' => $user,
            'profile' => $profile,
            'payments' => Payment::whereIn(
                'deliverable_id',
                $user->deliverables()->pluck('id')
            )->orderBy('created_at', 'desc')->get(),
        ]);
    }

    /**
     * Save the profile fields. Nothing here touches the WorkOS identity:
     * email and password live in WorkOS.
     */
    public function update(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'display_name' => ['required', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('settings')
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();

        $user = Auth::user();
        $user->update(['name' => $validated['display_name']]);
        $user->ensureProfile()->update([
            'display_name' => $validated['display_name'],
            'company' => $validated['company'] ?? null,
            'contact_email' => $validated['contact_email'] ?? $user->email,
        ]);

        return redirect()->route('settings')
            ->with('status', 'Account updated.');
    }
}
