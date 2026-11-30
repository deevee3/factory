<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Rule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    /**
     * Catalog: published starter packs and the pilot offer. Open to
     * visitors — no sign-in needed to look.
     */
    public function index(): View
    {
        return view('catalog', [
            'products' => Product::published()->orderBy('kind')->orderBy('price_cents')->get(),
            'ctaLabel' => Rule::value('cta', config('ownpack.cta_label')),
            'pilotCtaLabel' => Rule::value('pilot_cta', config('ownpack.pilot_cta_label')),
            'trustLabel' => Rule::value('trust', config('ownpack.trust_label')),
        ]);
    }

    /**
     * Product detail: description, included tools, system requirements,
     * license terms, and the buy button.
     */
    public function show(string $slug): View
    {
        $product = Product::published()->where('slug', $slug)->firstOrFail();

        return view('product', [
            'product' => $product,
            'tools' => $product->tools,
            'trustLabel' => Rule::value('trust', config('ownpack.trust_label')),
        ]);
    }
}
