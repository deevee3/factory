<?php

namespace App\Http\Controllers;

use App\Models\ContactClick;
use App\Models\Page;
use App\Models\PageView;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Signed-in home: the user's pages, the plan that unlocked the paid
     * features, and the view/contact counts the PRD measures.
     */
    public function index(): View
    {
        $user = Auth::user();

        $pages = Page::where('user_id', $user->id)->latest('id')->get()->map(function (Page $page) {
            return [
                'page' => $page,
                'views' => PageView::where('page_id', $page->id)->count(),
                'clicks' => ContactClick::where('page_id', $page->id)->count(),
            ];
        });

        return view('dashboard', [
            'user' => $user,
            'pages' => $pages,
            'plan' => $user->planName(),
        ]);
    }
}
