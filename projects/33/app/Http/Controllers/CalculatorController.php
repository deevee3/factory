<?php

namespace App\Http\Controllers;

use App\Models\Calculation;
use App\Models\ConversionRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CalculatorController extends Controller
{
    /**
     * The Freelancer Hourly Rate Calculator. Visitors can use it without an
     * account; results are stored only for signed-in users.
     */
    public function index(): View
    {
        return view('calculator', [
            'cta' => ConversionRule::forCondition('valid_calculation'),
            'calculation' => null,
            'inputs' => null,
            'hourlyRate' => null,
            'saved' => false,
        ]);
    }

    /**
     * Calculate, store, and show the result. An invalid result (hours <= 0)
     * renders the error and no CTA: the conversion rule only fires for a
     * valid calculation.
     */
    public function calculate(Request $request): View
    {
        $validated = $request->validate([
            'project_value' => ['required', 'numeric'],
            'expenses' => ['required', 'numeric'],
            'target_profit' => ['required', 'numeric'],
            'estimated_hours' => ['required', 'numeric'],
        ]);

        $hourlyRate = Calculation::hourlyRate(
            (float) $validated['project_value'],
            (float) $validated['expenses'],
            (float) $validated['target_profit'],
            (float) $validated['estimated_hours'],
        );

        $valid = $hourlyRate !== null;

        $calculation = null;

        if (Auth::check()) {
            $calculation = Calculation::create([
                'user_id' => Auth::user()->id,
                'project_value' => (float) $validated['project_value'],
                'expenses' => (float) $validated['expenses'],
                'target_profit' => (float) $validated['target_profit'],
                'estimated_hours' => (float) $validated['estimated_hours'],
                'hourly_rate' => $hourlyRate,
                'valid' => $valid,
            ]);
        }

        return view('calculator', [
            'cta' => $valid ? ConversionRule::forCondition('valid_calculation') : null,
            'calculation' => $calculation,
            'inputs' => $validated,
            'hourlyRate' => $hourlyRate,
            'saved' => Auth::check(),
        ]);
    }
}
