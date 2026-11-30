<?php

namespace App\Http\Controllers;

use App\Models\Neighborhood;
use App\Models\SubmissionReview;
use App\Services\LocalOnlyRule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * The signed-in local-only view: featured listings, this user's saved
     * items, the neighborhood selector, and the public local-only items.
     */
    public function index(LocalOnlyRule $rule): View
    {
        $user = request()->user();

        $items = $rule->visibleItems();

        return view('dashboard', [
            'user' => $user,
            'neighborhoods' => Neighborhood::where('is_active', true)->orderBy('name')->get(),
            'featuredItems' => $items->filter(fn ($item): bool => $item->isFeatured())->take(3),
            'items' => $items->take(6),
            'saves' => $user->saves()->with('item')->orderByDesc('created_at')->get(),
            'submissions' => SubmissionReview::where('user_id', $user->id)
                ->with('item')
                ->orderBy('created_at', 'desc')
                ->get(),
        ]);
    }
}
