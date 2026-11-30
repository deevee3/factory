<?php

namespace App\Http\Controllers;

use App\Models\Rule;
use App\Models\SeedDatum;
use Illuminate\View\View;

class RulesController extends Controller
{
    /**
     * The rules page: read-only seed tables used by intake and the detail
     * pages. Visitors can read them without an account.
     */
    public function index(): View
    {
        return view('rules', [
            'typeRules' => Rule::deliverableTypeRules(),
            'liabilityRules' => Rule::liabilityRules(),
            'seedValues' => SeedDatum::all(),
        ]);
    }
}
