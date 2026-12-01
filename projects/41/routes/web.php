<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\SettingsController;
use App\Models\KeywordRule;
use App\Models\SampleExpense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Landing page + ownership calculator preview
|--------------------------------------------------------------------------
|
| Visitors can run the calculator against the seeded keyword rules without an
| account. Saving an expense or a plan needs a signed-in user.
*/

Route::get('/', function () {
    return view('welcome', [
        'samples' => SampleExpense::all(),
        'estimate' => null,
    ]);
})->name('home');

Route::post('/calculator', function (Request $request) {
    $validated = $request->validate([
        'expense_name' => ['required', 'string', 'max:255'],
        'monthly_cost' => ['required', 'numeric', 'min:0', 'max:1000000'],
        'keyword' => ['nullable', 'string', 'max:255'],
    ]);

    $rule = KeywordRule::for($validated['keyword'] ?: $validated['expense_name']);
    $share = $rule->equity_share;

    return view('welcome', [
        'samples' => SampleExpense::all(),
        'estimate' => [
            'expense_name' => $validated['expense_name'],
            'monthly_cost' => $validated['monthly_cost'],
            'keyword' => $validated['keyword'] ?? '',
            'equity_share' => $share,
            'estimated_equity' => round($validated['monthly_cost'] * 12 * ($share / 100), 2),
            'ownership_score' => (int) min(100, 12 * 5 + $share),
            'next_action' => $rule->next_action,
        ],
    ]);
})->name('calculator');

/*
|--------------------------------------------------------------------------
| WorkOS AuthKit sign-in (shared Albert Pass application)
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::get('/auth/start', [AuthController::class, 'login'])->name('auth.start')->middleware('guest');
Route::get('/authenticate', [AuthController::class, 'callback'])->name('auth.callback')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
|--------------------------------------------------------------------------
| OwnPath — signed-in area
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.delete');

    Route::get('/plans', [PlanController::class, 'index'])->name('plans');
    Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
    Route::get('/plans/{plan}', [PlanController::class, 'show'])->name('plan');
    Route::post('/plans/{plan}/actions/{action}', [PlanController::class, 'toggleAction'])->name('plan.action');

    Route::get('/plans/{plan}/progress', [ProgressController::class, 'index'])->name('progress');
    Route::post('/plans/{plan}/progress', [ProgressController::class, 'store'])->name('progress.store');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/pay', [BillingController::class, 'pay'])->name('billing.pay');
    Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/checkout/success', [BillingController::class, 'checkoutSuccess'])->name('checkout.success');
    Route::get('/checkout/cancel', [BillingController::class, 'checkoutCancel'])->name('checkout.cancel');
});
