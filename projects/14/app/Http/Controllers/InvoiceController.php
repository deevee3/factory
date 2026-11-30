<?php

namespace App\Http\Controllers;

use App\Models\AccessGrant;
use App\Models\InvoiceRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    /**
     * Paid Stripe invoices and the access grants they bought.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('invoices', [
            'invoices' => InvoiceRecord::forUser($user),
            'grants' => AccessGrant::where('user_id', $user->id)->orderBy('created_at', 'desc')->get(),
        ]);
    }
}
