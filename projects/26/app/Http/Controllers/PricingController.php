<?php

namespace App\Http\Controllers;

use App\Models\BillingPlan;
use Illuminate\View\View;

class PricingController extends Controller
{
    public function index(): View
    {
        return view('pricing', [
            'plans' => BillingPlan::where('active', true)->orderBy('price_cents')->get(),
        ]);
    }
}
