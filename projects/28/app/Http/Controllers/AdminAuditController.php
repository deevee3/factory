<?php

namespace App\Http\Controllers;

use App\Models\AdminAction;
use App\Models\LicenseEvent;
use App\Models\Order;
use Illuminate\View\View;

class AdminAuditController extends Controller
{
    /**
     * Admin audit: product changes, license revocations/downloads, and
     * failed Stripe payments — each row links to the product or license it
     * touched.
     */
    public function index(): View
    {
        return view('admin/audit', [
            'actions' => AdminAction::with('admin')->latest()->limit(100)->get(),
            'events' => LicenseEvent::with('license.product', 'actor')->latest()->limit(100)->get(),
            'failedOrders' => Order::where('status', 'failed')->with('product')->latest()->get(),
            'counts' => [
                'starter_pack_orders' => Order::where('status', 'paid')->count(),
                'downloads' => LicenseEvent::where('event_type', 'downloaded')->count(),
                'revocations' => LicenseEvent::where('event_type', 'revoked')->count(),
                'admin_changes' => AdminAction::count(),
            ],
        ]);
    }
}
