<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\TemplateDownload;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TemplateController extends Controller
{
    /**
     * The template pack files served from app storage. Download is gated on a
     * paid Stripe order, so the pack stays locked until checkout completes.
     */
    public const FILES = [
        'freelancer-pricing-proposal.md' => 'Freelancer pricing proposal template',
        'freelancer-rate-worksheet.md' => 'Rate worksheet for the review',
    ];

    public function index(Request $request, StripeBilling $billing): View
    {
        $user = Auth::user();

        return view('templates', [
            'user' => $user,
            'order' => $user->paidOrder('template_pack'),
            'files' => self::FILES,
            'downloads' => TemplateDownload::where('user_id', $user->id)->count(),
            'configured' => $billing->isConfigured(),
        ]);
    }

    /**
     * "Buy template" — Stripe Checkout for the $19 Template Pack.
     */
    public function buy(Request $request, StripeBilling $billing): RedirectResponse
    {
        $result = $billing->startCheckout($request->user(), 'template_pack');

        if ($result['error']) {
            return redirect()->route('templates')
                ->with('error', $result['error']);
        }

        return $result['redirect'];
    }

    /**
     * Serve a template file, but only for a paid order. A free user gets the
     * lock message, not the file.
     */
    public function download(Request $request, string $file): Response|RedirectResponse
    {
        if (! isset(self::FILES[$file])) {
            abort(404, 'Unknown template file.');
        }

        // toolrank_settings records whether the pack has been released at all;
        // the flag is set by the webhook the first time an order is paid.
        if (Setting::get('template_pack_unlocked', 'false') !== 'true') {
            return redirect()->route('templates')
                ->with('error', 'The template pack is not released yet.');
        }

        $user = $request->user();
        $order = $user->paidOrder('template_pack');

        if (! $order) {
            $pending = $user->orders()->where('product', 'template_pack')->exists();

            return redirect()->route('templates')
                ->with('error', 'The template pack is locked: your order is '.($pending ? 'pending or failed, not paid' : 'not placed yet'). ' Buy it for $19 on the Billing page.');
        }

        TemplateDownload::record($user, $order, $file);

        $contents = Storage::disk('public')->get('templates/'.$file);

        return new Response($contents, 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$file.'"',
        ]);
    }
}
