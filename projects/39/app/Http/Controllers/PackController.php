<?php

namespace App\Http\Controllers;

use App\Models\ContentType;
use App\Models\FocusSession;
use App\Models\PackItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackController extends Controller
{
    /**
     * The pack page. Templates are visible only when a Stripe purchase is
     * paid (PRD rule: pack pages and templates are visible only when the
     * purchase status is paid).
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('pack', [
            'user' => $user,
            'packItems' => $user->hasPack() ? PackItem::inOrder() : [],
            'purchase' => $user->packPurchases()->orderBy('id', 'desc')->first(),
        ]);
    }

    /**
     * "Start this template" creates a session with the pack item's preset
     * duration and a reference to the pack item.
     */
    public function start(Request $request, PackItem $item): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasPack()) {
            return redirect()->route('pack')
                ->with('error', 'The pack templates unlock after Stripe confirms the $19 purchase.');
        }

        $contentType = ContentType::firstOrCreate(
            ['name' => $item->type],
            ['default_duration_minutes' => $item->duration_minutes, 'is_sample' => false],
        );

        $session = FocusSession::create([
            'user_id' => $user->id,
            'content_type_id' => $contentType->id,
            'duration_seconds' => $item->duration_minutes * 60,
            'started_at' => now(),
            'elapsed_seconds' => 0,
            'distraction_count' => 0,
            'completed' => false,
            'pack_item_id' => $item->id,
        ]);

        return redirect()->route('sessions.show', $session)
            ->with('status', 'Pack day '.$item->day.' started: '.$item->title.', '.$item->duration_minutes.' minutes.');
    }
}
