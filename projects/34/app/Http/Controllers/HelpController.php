<?php

namespace App\Http\Controllers;

use App\Models\KeywordRule;
use App\Models\Rule;
use Illuminate\View\View;

class HelpController extends Controller
{
    /**
     * Disclaimer and help: what the scoring means, what it is not, and how to
     * reach us. Public — no account needed.
     */
    public function index(): View
    {
        return view('help', [
            'rules' => Rule::ordered(),
            'keywordCount' => KeywordRule::count(),
        ]);
    }
}
