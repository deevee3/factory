<?php

namespace App\Http\Controllers;

use App\Models\ContactClick;
use App\Models\Page;
use App\Models\PageView;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PublicPageController extends Controller
{
    /**
     * The public plain page at /p/{slug}. The server records the view
     * before rendering the page.
     */
    public function show(string $slug): View
    {
        $page = Page::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        PageView::create(['page_id' => $page->id, 'viewed_at' => now()]);

        return view('pages.public', [
            'page' => $page,
            'views' => PageView::where('page_id', $page->id)->count(),
            'clicks' => ContactClick::where('page_id', $page->id)->count(),
        ]);
    }

    /**
     * Contact button: record the click, then open the mailto link.
     */
    public function contact(string $slug): RedirectResponse
    {
        $page = Page::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        ContactClick::create(['page_id' => $page->id, 'clicked_at' => now()]);

        return redirect('mailto:'.$page->contact);
    }
}
