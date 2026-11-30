<?php

namespace App\Http\Controllers;

use App\Models\Rule;
use Illuminate\View\View;

/**
 * Help page (PRD page "Help page"): the anchor method, the rule table as it is
 * stored in the shared database, and the privacy expectations.
 */
class HelpController extends Controller
{
    public function index(): View
    {
        return view('help', [
            'rules' => Rule::keywordRules(),
            'defaultRule' => Rule::where('is_default', true)->first(),
        ]);
    }
}
