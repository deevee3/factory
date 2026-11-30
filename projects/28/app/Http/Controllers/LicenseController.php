<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class LicenseController extends Controller
{
    /**
     * License account: every license this buyer owns, its key, its status,
     * the tokenized download link, and the support note.
     */
    public function index(): View
    {
        $licenses = request()->user()
            ->licenses()
            ->with('product', 'downloads')
            ->latest('issued_at')
            ->get();

        return view('licenses', [
            'licenses' => $licenses,
            'trustLabel' => \App\Models\Rule::value('trust', config('ownpack.trust_label')),
        ]);
    }
}
